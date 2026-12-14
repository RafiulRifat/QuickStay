<?php
namespace App\Jobs;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;

final class SendStayConfirmation implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries=3;
    public array $backoff=[60,300];

    public function __construct(public string $reference) {}

    public function handle(): void
    {
        if (!config('services.hotel.confirmations') || config('mail.default')==='array') {
            return;
        }
        $booking=Booking::where('reference',$this->reference)->where('stay_status','confirmed')->first();
        if (!$booking || !$booking->user_id) {
            return;
        }
        $owner=User::whereKey($booking->user_id)->where('status','active')->whereNotNull('email_verified_at')->first();
        if (!$owner || $owner->email !== $booking->email) {
            return;
        }
        $text="Your QuickStay reservation is confirmed. Sign in to view your stay.\n".route('receipt',$booking->reference);
        Mail::raw($text,fn($mail)=>$mail->to($owner->email)->subject('QuickStay | Reservation confirmed'));
    }
}
