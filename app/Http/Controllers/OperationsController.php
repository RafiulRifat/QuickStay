<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Services\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    const ROLES = ['manager','reception','accounts','housekeeping','maintenance','dining','events','wellness','concierge'];
    const CONDITIONS = ['ready','cleaning','maintenance'];

    public function board(Request $request)
    {
        abort_unless(Hotel::can(...self::ROLES),403);
        $today = now('Asia/Dhaka')->toDateString();
        $manager = Hotel::can();
        $inventory = Hotel::can('housekeeping','maintenance','reception','accounts');
        $desk = Hotel::can('reception','accounts');
        $services = array_filter(array_keys(ConciergeController::MENU),fn($s)=>Hotel::can($s));
        $orders = DB::table('hotel_orders')->whereIn('service',$services)->orderByRaw("case state when 'requested' then 0 when 'approved' then 1 else 2 end")
            ->orderBy('day')->orderBy('slot')->paginate(20);
        $units = collect();
        $sales = [];
        $metrics = [];
        if ($inventory) {
            $units = DB::table('room_numbers')->where('status','Active')->orderBy('room_no')->get();
            $occupied = DB::table('booking_room_lists as a')->join('bookings as b','b.id','=','a.booking_id')
                ->where('b.stay_status','checked_in')->pluck('a.room_number_id');
            $reserved = DB::table('unit_nights as n')->join('bookings as b','b.id','=','n.booking_id')
                ->where('n.stay_date',$today)->where('b.stay_status','confirmed')->pluck('n.room_number_id');
            foreach ($units as $unit) {
                $unit->state = $occupied->contains($unit->id)?'occupied':($unit->condition==='ready' && $reserved->contains($unit->id)?'reserved':$unit->condition);
            }
            $sellable = $units->where('condition','!=','maintenance');
            $metrics = [
                'Active rooms'=>$units->count(),'Available'=>$units->where('state','ready')->count(),
                'Occupied'=>$units->where('state','occupied')->count(),'Maintenance'=>$units->where('state','maintenance')->count(),
                'Occupancy'=>($sellable->count()?round(100*$units->where('state','occupied')->count()/$sellable->count(),1):0).'%',
            ];
        }
        if ($desk) {
            $metrics['Expected arrivals'] = Booking::where('check_in',$today)->where('stay_status','confirmed')->count();
            $metrics['Due out'] = Booking::where('check_out',$today)->where('stay_status','checked_in')->count();
            $sales = $this->sales();
            $recent = Booking::whereNotNull('reference')->where('created_at','>=',now('Asia/Dhaka')->startOfDay()->subDays(29)->utc());
            $created = (clone $recent)->count();
            $cancelled = (clone $recent)->where('stay_status','cancelled')->count();
            $metrics['Bookings · 30 days']=$created;
            $metrics['Cancellation rate · 30 days']=$created?round(100*$cancelled/$created,1).'%':'—';
            // Snapshot ADR/RevPAR use accommodation only, averaged over each in-house stay.
            $inHouse = Booking::where('stay_status','checked_in')->where('check_in','<=',$today)->where('check_out','>',$today)->get();
            $revenue = $inHouse->sum(function ($b) {
                $lines=json_decode($b->package??'{}',true)['lines']??[];
                return (($lines['Accommodation']??$b->total_paisa)+($lines['Discount']??0))/max(1,$b->total_night)/100;
            });
            $sold=$inHouse->sum('number_of_rooms');
            $metrics['In-house ADR · BDT']=$sold?number_format($revenue/$sold,2):'—';
            $metrics['In-house RevPAR · BDT']=$sellable->count()?number_format($revenue/$sellable->count(),2):'—';
        }
        $reviews = $manager?DB::table('stay_reviews')->latest('id')->paginate(10,['*'],'reviews'):collect();
        $logs = $manager?DB::table('hotel_log')->latest('id')->limit(25)->get():collect();
        return view('grand.board',compact('orders','units','metrics','sales','logs','reviews','manager','desk','today','services'));
    }

    private function sales(): array
    {
        $sales=[];
        $start = now('Asia/Dhaka')->startOfDay();
        foreach ([1,7,30] as $days) {
            $from = $start->copy()->subDays($days-1)->setTimezone(config('app.timezone'));
            $entries = DB::table('desk_events')->where('created_at','>=',$from);
            $cash = (clone $entries)->where('action','collect')->sum('cash_paisa');
            $refunds = (clone $entries)->where('action','refund')->sum('cash_paisa');
            $sales[] = [$days,$cash/100,$refunds/100,($cash-$refunds)/100];
        }
        return $sales;
    }

    public function export()
    {
        abort_unless(Hotel::can('accounts'),403);
        Hotel::log('export','cash');
        $rows = $this->sales();
        return response()->streamDownload(function () use ($rows) {
            $out=fopen('php://output','w');
            fputcsv($out,['Days through today (Dhaka)','Cash BDT','Refunds BDT','Net BDT']);
            foreach ($rows as $row) {
                fputcsv($out,$row);
            }
            fclose($out);
        },'collections-'.now('Asia/Dhaka')->toDateString().'.csv');
    }

    public function room(Request $request, int $id)
    {
        abort_unless(Hotel::can('housekeeping','maintenance'),403);
        $next = $request->validate(['condition'=>['required',Rule::in(self::CONDITIONS)]])['condition'];
        DB::transaction(function () use ($id,$next) {
            $query = DB::table('room_numbers')->where('id',$id);
            $room = $query->first() ?? abort(404);
            DB::table('rooms')->where('id',$room->rooms_id)->lockForUpdate()->first();
            $room = $query->lockForUpdate()->first() ?? abort(404);
            if ($next==='maintenance' || $room->condition==='maintenance') {
                abort_unless(Hotel::can('maintenance'),403);
            }
            abort_if(DB::table('booking_room_lists as a')->join('bookings as b','b.id','=','a.booking_id')
                ->where('a.room_number_id',$id)->where('b.stay_status','checked_in')->exists(),409);
            if ($next==='maintenance') {
                abort_if(DB::table('unit_nights')->where('room_number_id',$id)
                    ->where('stay_date','>=',now('Asia/Dhaka')->toDateString())->exists(),409);
            }
            $query->update(['condition'=>$next]);
            Hotel::log('unit.'.$next,$id);
        });
        return back()->with('message',__('Room updated.'));
    }

    public function publish(Request $request, int $id)
    {
        abort_unless(Hotel::can(),403);
        $request->validate(['published'=>'required|boolean']);
        DB::table('stay_reviews')->where('id',$id)->update(['published'=>$request->boolean('published')]);
        Hotel::log($request->boolean('published')?'publish':'hide',$id);
        return back();
    }

    public function assign(Request $request)
    {
        abort_unless(auth()->user()->role==='admin' && Hotel::can(),403);
        $data = $request->validate(['email'=>'required|email','department'=>['nullable','present',Rule::in(self::ROLES)]]);
        $user = User::where('role','user')->where('email',$data['email'])->firstOrFail();
        $user->update(['department'=>$data['department']]);
        Hotel::log('access.'.($data['department']??'guest'),$user->id);
        return back()->with('message','Access updated');
    }

    public function rates(Request $request)
    {
        abort_unless(Hotel::can(),403);
        $data=$request->validate([
            'season_start'=>'required|date_format:Y-m-d','season_end'=>'required|date_format:Y-m-d|after_or_equal:season_start',
            'season_percent'=>'required|integer|between:-50,100','coupon'=>'required|alpha_num:ascii|max:24',
            'coupon_percent'=>'required|integer|between:0,50','service_percent'=>'required|integer|between:0,30',
            'vat_percent'=>'required|integer|between:0,30','offer'=>'required|string|max:100','offer_bn'=>'required|string|max:100',
        ]);
        $data['coupon']=strtoupper($data['coupon']);
        DB::transaction(function () use ($data) {
            foreach ($data as $key=>$value) {
                DB::table('hotel_settings')->updateOrInsert(['key'=>$key],['value'=>(string)$value]);
            }
            Hotel::log('publish.rates', $data['coupon']);
        });
        return back()->with('message','Published');
    }
}
