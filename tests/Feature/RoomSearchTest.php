<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_repeatable_and_renders_the_catalog(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('rooms', 3);
        $this->assertDatabaseCount('room_numbers', 6);
        $this->get('/')->assertOk()->assertSee('Garden Twin');
        $this->get('/rooms')->assertOk()->assertSee('Garden Twin');
        $this->get('/room/details/1')->assertOk()->assertSee('Garden Twin');
        $this->get('/search/room/details/1?check_in=2099-02-04&check_out=2099-02-06')
            ->assertOk()->assertSee('Garden Twin');
        $this->get('/bookings?check_in=2099-02-04&check_out=2099-02-06&persion=04')
            ->assertOk()->assertViewHas('rooms', fn ($rooms) =>
                $rooms->pluck('type.name')->all() === ['Family Suite']);
    }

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
