<?php
namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Ledger
{
    // Call while the parent booking is locked. Never credits an actual stay.
    public static function simulate(Booking $booking, array $input): void
    {
        $payments = DB::table('stay_payments')->where('booking_id',$booking->id);
        if ((clone $payments)->where('reference',$input['reference'])->exists()) {
            return;
        }
        $remaining = $booking->total_paisa - (clone $payments)->where('state','simulated')->sum('paisa');
        $paisa = $input['portion']==='half' ? intdiv($booking->total_paisa,2) : $remaining;
        abort_unless($booking->stay_status==='confirmed' && $booking->payment_status==='unpaid'
            && $paisa > 0 && $paisa <= $remaining,409);
        $payments->insert([
            'booking_id'=>$booking->id,'reference'=>$input['reference'],'method'=>$input['method'],
            'paisa'=>$input['result']==='success'?$paisa:0,
            'state'=>$input['result']==='success'?'simulated':$input['result'],
            'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    public static function reverseDemo(Booking $booking): void
    {
        $paid = DB::table('stay_payments')->where('booking_id',$booking->id)
            ->whereIn('state',['simulated','reversed'])->sum('paisa');
        if ($paid>0) {
            DB::table('stay_payments')->insert([
                'booking_id'=>$booking->id,'reference'=>(string)Str::uuid(),'method'=>'demo',
                'paisa'=>-$paid,'state'=>'reversed','created_at'=>now(),'updated_at'=>now(),
            ]);
        }
    }
}
