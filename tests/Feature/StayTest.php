<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Services\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StayTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_continuous_units_count_and_departure_is_free(): void
    {
        $room = Room::create(['roomtype_id' => 1, 'total_adult' => 2, 'price' => '3000', 'discount' => 10, 'status' => 1]);
        $start = now()->addDays(4);
        $stay = Stay::from(['check_in' => $start->toDateString(), 'check_out' => $start->copy()->addDays(2)->toDateString(),
            'persion' => '04', 'number_of_rooms' => '02']);
        $this->assertSame(1080000, $stay->price($room));
        $booking = DB::table('bookings')->insertGetId(['rooms_id' => $room->id]);
        foreach ($stay->dates as $date) {
            $unit = $room->room_numbers()->create(['room_type_id' => 1, 'status' => 'Active']);
            DB::table('unit_nights')->insert(['booking_id' => $booking, 'room_number_id' => $unit->id, 'stay_date' => $date]);
        }
        $this->assertSame([], $stay->units($room));
        $this->assertFalse($stay->availableCategories()->exists());
        $next = Stay::from(['check_in' => $stay->data['check_out'], 'check_out' => $start->copy()->addDays(3)->toDateString()]);
        $this->assertCount(2, $next->units($room));
        $this->assertTrue($next->availableCategories()->exists());
    }

    public function test_reversed_dates_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        Stay::from(['check_in' => '2099-02-05', 'check_out' => '2099-02-04']);
    }
}
