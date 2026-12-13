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
        $action = $request->validate(['action' => 'required|in:arrive,collect,depart'])['action'];
        DB::transaction(function () use ($reference, $action, $request) {
            $booking = Booking::where('reference', $reference)->lockForUpdate()->firstOrFail();
            $today = now('Asia/Dhaka')->toDateString();

            if ($action === 'arrive') {
                abort_unless($booking->stay_status === 'confirmed' && $booking->check_in <= $today
                    && $booking->check_out > $today, 409);
                $booking->stay_status = 'checked_in';
            } elseif ($action === 'collect') {
                abort_unless($booking->stay_status === 'checked_in' && $booking->payment_status === 'unpaid', 409);
                $booking->payment_status = 'paid';
            } else {
                abort_unless($booking->stay_status === 'checked_in' && $booking->payment_status === 'paid', 409);
                $booking->stay_status = 'checked_out';
            }
            $booking->save();
            DB::table('desk_events')->insert([
                'booking_id' => $booking->id, 'user_id' => $request->user()->id, 'action' => $action,
                'cash_paisa' => $action === 'collect' ? $booking->total_paisa : 0, 'created_at' => now(),
            ]);
        }, 3);

        return redirect()->route('booking.list');
    }
}
