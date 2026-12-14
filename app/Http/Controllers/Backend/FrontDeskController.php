<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FrontDeskController extends Controller
{
    public function update(Request $request, string $reference)
    {
        $action = $request->validate(['action' => 'required|in:arrive,collect,depart,no_show,cancel,refund'])['action'];
        abort_unless(\App\Services\Hotel::can(...match ($action) {
            'refund' => [],
            'collect' => ['reception','accounts'],
            default => ['reception'],
        }),403);
        DB::transaction(function () use ($reference, $action, $request) {
            $target = Booking::where('reference',$reference)->firstOrFail();
            DB::table('rooms')->where('id',$target->rooms_id)->lockForUpdate()->first();
            $booking = Booking::where('reference', $reference)->lockForUpdate()->firstOrFail();
            $today = now('Asia/Dhaka')->toDateString();

            $units = DB::table('booking_room_lists')->where('booking_id',$booking->id)->pluck('room_number_id');
            $rooms = DB::table('room_numbers')->whereIn('id',$units);
            if (in_array($action,['no_show','cancel'],true)) {
                abort_unless($booking->stay_status==='confirmed' && $booking->payment_status==='unpaid',409);
                if ($action==='no_show') {
                    abort_unless($booking->check_in < $today,409);
                } else {
                    abort_if((json_decode($booking->package ?? '{}',true)['plan']??'')==='advance',409);
                }
                $booking->stay_status=$action==='cancel'?'cancelled':'no_show';
                foreach (['unit_nights','room_booked_dates','booking_room_lists'] as $table) {
                    DB::table($table)->where('booking_id',$booking->id)->delete();
                }
                DB::table('hotel_orders')->where('booking_id',$booking->id)->whereIn('state',['requested','approved'])->update(['state'=>'cancelled']);
                \App\Services\Ledger::reverseDemo($booking);
            } elseif ($action==='refund') {
                abort_unless($booking->stay_status==='checked_out' && $booking->payment_status==='paid',409);
                $booking->payment_status='refunded';
            } elseif ($action === 'arrive') {
                abort_if((clone $rooms)->where('condition','!=','ready')->exists(),409);
                abort_if(DB::table('booking_room_lists as a')->join('bookings as b','b.id','=','a.booking_id')
                    ->whereIn('a.room_number_id',$units)->where('b.stay_status','checked_in')->exists(),409);
                abort_unless($booking->stay_status === 'confirmed' && $booking->check_in <= $today
                    && $booking->check_out > $today, 409);
                $booking->stay_status = 'checked_in';
            } elseif ($action === 'collect') {
                abort_unless($booking->stay_status === 'checked_in' && $booking->payment_status === 'unpaid', 409);
                $booking->payment_status = 'paid';
                $booking->payment_method='cash';
                \App\Services\Ledger::reverseDemo($booking);
            } else {
                abort_unless($booking->stay_status === 'checked_in' && $booking->payment_status === 'paid', 409);
                $booking->stay_status = 'checked_out';
                $rooms->update(['condition'=>'cleaning']);
            }
            $booking->save();
            \App\Services\Hotel::log('desk.'.$action,$booking->reference);
            DB::table('desk_events')->insert([
                'booking_id' => $booking->id, 'user_id' => $request->user()->id, 'action' => $action,
                'cash_paisa' => in_array($action,['collect','refund'],true) ? $booking->total_paisa : 0, 'created_at' => now(),
            ]);
        }, 3);

        return redirect()->route('booking.list');
    }
}
