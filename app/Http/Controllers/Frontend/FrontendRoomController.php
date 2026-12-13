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
        $roomdetails = Room::where('status', 1)->findOrFail($id);
        $multiImage = MultiImage::where('rooms_id', $id)->get();
        $facility = Facility::where('rooms_id', $id)->get();
        $otherRooms = Room::where('status', 1)->whereKeyNot($id)->latest()->limit(2)->get();
        return view('frontend.room.room_details', compact('roomdetails', 'multiImage', 'facility', 'otherRooms'));
    }

    public function BookingSearch(Request $request)
    {
        $stay = Stay::from($request->query());
        $rooms = Room::with('type')->where('status', 1)->whereNotNull('price')->get()
            ->filter(fn ($room) => count($stay->units($room)) >= $stay->data['number_of_rooms']);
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
