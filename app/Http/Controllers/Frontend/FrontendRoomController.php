<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\MultiImage;
use App\Models\Facility;
use App\Services\Stay;
use Illuminate\Http\Request;

class FrontendRoomController extends Controller
{
    public function AllFrontendRoomList()
    {
        $rooms = Room::with('type')->where('status', 1)->whereNotNull('price')->latest()->get();
        return view('frontend.room.all_rooms', compact('rooms'));
    }

    public function RoomDetailsPage($id)
    {
        request()->validate(['check_in'=>'nullable|date_format:Y-m-d','check_out'=>'nullable|date_format:Y-m-d','coupon'=>'nullable|string|max:32']);
        $roomdetails = Room::where('status', 1)->whereNotNull('price')->findOrFail($id);
        $multiImage = MultiImage::where('rooms_id', $id)->get();
        $facility = Facility::where('rooms_id', $id)->get();
        $date = request()->validate(['from'=>'nullable|date_format:Y-m-d'])['from'] ?? null;
        $today = now('Asia/Dhaka')->startOfDay();
        $first = $date ? $today->copy()->max(\Carbon\Carbon::parse($date,'Asia/Dhaka')) : $today;
        $first = $first->min($today->copy()->addYear());
        $last = $first->copy()->addDays(13)->toDateString();
        $units = $roomdetails->room_numbers()->where('condition','!=','maintenance')->pluck('id');
        $taken = \DB::table('unit_nights')->whereIn('room_number_id',$units)->whereBetween('stay_date',[$first->toDateString(),$last])
            ->selectRaw('stay_date, count(*) as n')->groupBy('stay_date')->pluck('n','stay_date');
        $legacy = \DB::table('bookings')->where('rooms_id',$id)->whereNull('reference')
            ->where('check_in','<=',$last)->where('check_out','>',$first->toDateString())->get(['check_in','check_out']);
        $calendar=[];
        for ($i=0;$i<14;$i++) {
            $day=$first->copy()->addDays($i)->toDateString();
            $blocked=$legacy->contains(fn($b)=>$b->check_in<=$day && $b->check_out>$day);
            $calendar[$day]=$blocked?0:$units->count()-($taken[$day]??0);
        }
        if (!auth()->check()) {
            request()->session()->put('url.intended',request()->fullUrl());
        }
        return view('frontend.room.room_details', compact('roomdetails','multiImage','facility','calendar','first'));
    }

    public function BookingSearch(Request $request)
    {
        $stay = Stay::from($request->query());
        $filters=$request->validate(['budget'=>'nullable|integer|min:1','amenity'=>'nullable|string|max:80']);
        $rooms = Room::with('type')->where('status', 1)->whereNotNull('price')
            ->when($filters['amenity']??null,fn($q,$value)=>$q->whereIn('id',Facility::where('facility_name',$value)->select('rooms_id')))
            ->get()->filter(fn ($room) => count($stay->units($room)) >= $stay->data['number_of_rooms']
                && (empty($filters['budget']) || $stay->price($room)<=$filters['budget']*100));
        return view('frontend.room.search_room', compact('rooms', 'stay'));
    }

    public function SearchRoomDetails(Request $request, $id)
    {
        if (!$request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }
        return view('frontend.room.search_room_details', $this->RoomDetailsPage($id)->getData() + ['room_id' => $id]);
    }

    public function CheckRoomAvailability(Request $request)
    {
        $stay = Stay::from($request->query());
        $room = Room::findOrFail($request->validate(['room_id' => 'required|integer'])['room_id']);
        return response()->json(['available_room' => count($stay->units($room)), 'total_nights' => count($stay->dates)]);
    }
}
