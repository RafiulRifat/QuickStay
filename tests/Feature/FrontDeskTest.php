<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FrontDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_staff_can_arrive_collect_once_and_depart_in_order(): void
    {
        $reference = (string) Str::uuid();
        Booking::create([
            'reference' => $reference, 'stay_status' => 'confirmed', 'payment_status' => 'unpaid',
            'check_in' => now('Asia/Dhaka')->toDateString(), 'check_out' => now('Asia/Dhaka')->addDay()->toDateString(),
            'total_paisa' => 123400,
        ]);
        $url = '/staff/reservations/'.$reference;
        $this->actingAs(User::factory()->create(['role' => 'user']))->post($url, ['action' => 'arrive'])->assertRedirect('/dashboard');
        $this->assertDatabaseCount('desk_events', 0);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post($url, ['action' => 'arrive'])->assertRedirect('/booking/list');
        $this->post($url, ['action' => 'depart'])->assertStatus(409);
        $this->post($url, ['action' => 'collect'])->assertRedirect('/booking/list');
        $this->post($url, ['action' => 'collect'])->assertStatus(409);
        $this->post($url, ['action' => 'depart'])->assertRedirect('/booking/list');
        $this->assertDatabaseCount('desk_events', 3);
        $this->assertDatabaseHas('desk_events', ['action' => 'collect', 'cash_paisa' => 123400]);
        $this->assertDatabaseHas('bookings', ['stay_status' => 'checked_out']);
    }
}
