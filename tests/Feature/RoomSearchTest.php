<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_with_legacy_guest_count_shows_the_full_bdt_price(): void
    {
        $room = Room::create(['roomtype_id' => 1, 'price' => 3500, 'total_adult' => 2]);
        $room->room_numbers()->create(['room_type_id' => 1, 'status' => 'Active']);
        $this->get('/bookings?check_in=2099-02-04&check_out=2099-02-06&persion=02')
            ->assertOk()->assertSee('BDT 7,000.00');
        $this->getJson('/check_room_availability?room_id='.$room->id.'&check_in=2099-02-04&check_out=2099-02-06')
            ->assertJson(['available_room' => 1, 'total_nights' => 2]);
    }
}
