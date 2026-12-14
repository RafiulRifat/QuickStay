<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Services\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConciergeController extends Controller
{
    // BDT per person, service windows and maximum guests per sitting and optional dining image.
    public const MENU = [
        'dining' => [
            'The Grand Table · breakfast buffet' => [850,['07:30','09:30'],40, '/frontend/assets/img/restaurant/breakfast-img1.jpg'],
            'Bengal Heritage · Bengali lunch' => [1450,['12:00','14:00'],32, '/grand/dining/bengal.jpg'],
            'Skyline Lounge · rooftop dinner' => [2250,['18:00','20:30'],24, '/grand/dining/skyline.jpg'],
            'The Coffee Atelier · tea and pastries' => [650,['11:00','16:00'],16, '/grand/dining/atelier.jpg'],
            'Ramadan · Iftar buffet' => [1800,['17:30'],40, '/grand/dining/iftar.jpg'],
            'Ramadan · Sehri' => [1200,['03:00'],40, '/frontend/assets/img/restaurant/breakfast-img3.jpg'],
        ],
        'wellness' => [
            'Spa · 60 minute massage' => [4200,['10:00','12:00','15:00','17:00'],2],
            'Pool · day pass' => [1900,['09:00','14:00'],20],
            'Fitness studio' => [950,['07:00','12:00','17:00'],10],
            'Poolside lunch' => [1600,['12:30','14:00'],12],
        ],
        'events' => [
            'Grand Ballroom · wedding or walima' => [3200,['12:00','19:00'],300],
            'Boardroom · corporate meeting' => [1800,['09:00','14:00'],24],
            'Terrace · birthday dinner' => [2500,['18:00'],50],
        ],
        'concierge' => [
            'Airport transfer' => [1100,['06:00','12:00','18:00','23:00'],4],
            'Room service · Bengali dinner' => [1250,['18:30','20:00','21:30'],8],
            'Room upgrade request' => [0,['14:00'],10],
            'Lost and found' => [0,['09:00','17:00'],20],
            'Guest assistance' => [0,['08:00','16:00','22:00'],25],
        ],
    ];

    public function catalogue(Request $request, string $service)
    {
        abort_unless(isset(self::MENU[$service]),404);
        $day = $request->validate(['day'=>'sometimes|date_format:Y-m-d'])['day'] ?? now('Asia/Dhaka')->addDay()->toDateString();
        if (!$request->user()) {
            $request->session()->put('url.intended',url('/services/'.$service).'?day='.$day);
        }
        $menu = self::MENU[$service];
        $taken = DB::table('hotel_orders')->where(compact('service','day'))->whereIn('state',['requested','approved'])
            ->get(['selection','slot','party'])->groupBy(fn($o)=>$o->selection.$o->slot);
        $stays = Booking::where('user_id',auth()->id())->whereNotNull('reference')->whereIn('stay_status',['confirmed','checked_in'])->get();
        return view('grand.services', compact('day','service','menu','taken','stays'));
    }

    public function order(Request $request, string $service)
    {
        $data = $request->validate([
            'selection'=>'required|string', 'day'=>'required|date_format:Y-m-d','slot'=>'required|string',
            'party'=>'required|integer|min:1|max:300','note'=>'nullable|string|max:500','booking_id'=>'nullable|integer',
        ]);
        $selection = $data['selection'];
        abort_unless(isset(self::MENU[$service][$selection]),422);
        [$price,$slots,$limit] = self::MENU[$service][$selection];
        $slot = $data['slot'];
        $day = $data['day'];
        abort_unless(in_array($slot,$slots,true),422);
        if ("$day $slot" <= now('Asia/Dhaka')->format('Y-m-d H:i')) {
            throw ValidationException::withMessages(['day'=>__('Select a future time.')]);
        }
        DB::transaction(function () use ($service,$data,$price,$selection,$slot,$day,$limit) {
            // Serialize reservations for the same venue across users.
            DB::table('hotel_settings')->where('key','slots_'.$service)->lockForUpdate()->first() ?? abort(503);
            if (!empty($data['booking_id']) || str_starts_with($selection,'Room ')) {
                $stay = Booking::where('user_id',auth()->id())->whereIn('stay_status',['confirmed','checked_in'])
                    ->lockForUpdate()->findOrFail($data['booking_id'] ?? 0);
                abort_unless($stay->check_in <= $day && $stay->check_out >= $day,422);
                if (str_starts_with($selection,'Room service')) {
                    abort_unless($stay->stay_status==='checked_in' && $day < $stay->check_out,409);
                }
            }
            $active = DB::table('hotel_orders')->where(compact('service','selection','day','slot'))
                ->whereIn('state',['requested','approved'])->lockForUpdate()->get();
            if ($active->contains('user_id',auth()->id()) || $active->sum('party') + $data['party'] > $limit ||
                ($service==='events' && $active->isNotEmpty())) {
                throw ValidationException::withMessages(['slot'=>__('Choose another time or a smaller party.')]);
            }
            DB::table('hotel_orders')->insert($data + [
                'service'=>$service,'amount'=>$price*100*$data['party'],'user_id'=>auth()->id(),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        return redirect('/dashboard')->with('message',__('Request received. Check your dashboard for confirmation.'));
    }

    public function respond(Request $request, int $id)
    {
        $data = $request->validate(['state'=>'required|in:approved,declined,cancelled,completed','reply'=>'nullable|string|max:500']);
        DB::transaction(function () use ($data,$id) {
            $order = DB::table('hotel_orders')->lockForUpdate()->find($id);
            abort_unless($order,404);
            if ($data['state']==='cancelled') {
                abort_unless($order->user_id===auth()->id() && $order->state==='requested',403);
                unset($data['reply']);
            } else {
                abort_unless(Hotel::can($order->service),403);
                abort_unless($order->state===($data['state']==='completed'?'approved':'requested'),409);
                Hotel::log('service.'.$data['state'],$id);
            }
            DB::table('hotel_orders')->where('id',$id)->update($data+['updated_at'=>now()]);
        });
        return back();
    }

    public function save(Room $room)
    {
        $keys = ['room_id'=>$room->id,'user_id'=>auth()->id()];
        if (request()->isMethod('delete')) {
            DB::table('saved_rooms')->where($keys)->delete();
        } else {
            DB::table('saved_rooms')->insertOrIgnore($keys);
        }
        return redirect('/dashboard');
    }

    public function review(Request $request, string $reference)
    {
        $stay = Booking::where('reference',$reference)->where('user_id',auth()->id())->where('stay_status','checked_out')->firstOrFail();
        $data = $request->validate(['stars'=>'required|integer|between:1,5','comment'=>'required|string|max:600']);
        DB::table('stay_reviews')->insertOrIgnore($data+['booking_id'=>$stay->id,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('message',__('Thank you. Reviews are moderated before publication.'));
    }
}
