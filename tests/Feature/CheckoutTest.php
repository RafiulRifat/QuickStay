<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_only_view_and_cancel_their_own_session_receipt(): void
    {
        $this->seed();
        $input=['room_id'=>1,'check_in'=>'2099-04-01','check_out'=>'2099-04-03'];
        $this->post('/booking/store',$input)->assertRedirect('/checkout');
        $this->get('/checkout')->assertOk();
        $reference=session('book_date.reference');
        $contact=compact('reference')+['terms'=>'on','phone'=>'01700000000','name'=>'Guest'];
        $this->post('/checkout',$contact)->assertRedirect(route('receipt',$reference));
        $this->post('/checkout',$contact)->assertRedirect(route('receipt',$reference));
        $this->assertDatabaseCount('bookings',1);
        $this->get(route('receipt',$reference))->assertOk()->assertSee('Guest');
        $refs=session('guest_receipts');
        $this->flushSession();
        $this->get(route('receipt',$reference))->assertNotFound();
        $this->post(route('cancel',$reference),['confirm'=>'on'])->assertNotFound();
        $this->withSession(['guest_receipts'=>$refs])->post(route('cancel',$reference),['confirm'=>'on'])->assertRedirect();
        $this->assertDatabaseCount('unit_nights',0);
    }

    public function test_checkout_reserves_every_night_once_and_protects_the_receipt(): void
    {
        $room = Room::create(['roomtype_id' => 1, 'price' => '3000', 'total_adult' => 2]);
        $room->room_numbers()->create(['room_type_id' => 1, 'status' => 'Active']);
        $guest = User::factory()->create();
        $request = ['room_id' => $room->id, 'check_in' => '2099-01-12', 'check_out' => '2099-01-14',
            'number_of_rooms' => '01', 'persion' => '02', 'available_room' => 99];
        $this->actingAs($guest)->post('/booking/store', $request)->assertRedirect('/checkout');
        $this->get('/checkout')->assertOk()->assertSee('6,000.00');
        $ref = session('book_date.reference');
        $contact = ['reference' => $ref, 'phone' => '01700000000', 'name' => 'Demo', 'terms' => 'on', 'total' => 1];
        foreach ([1, 2] as $attempt) {
            $this->post('/checkout', $contact)->assertRedirect(route('receipt', $ref));
        }
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('bookings', ['total_paisa' => 600000, 'phone' => '+8801700000000']);
        $this->assertDatabaseCount('unit_nights', 2);
        $this->get('/dashboard')->assertOk()->assertViewHas('counts', fn ($counts) => $counts['confirmed'] === 1);
        $this->get(route('receipt', $ref))->assertOk()->assertSee('6,000.00');
        $payment = ['method'=>'bKash','portion'=>'half','result'=>'success','reference'=>(string)\Illuminate\Support\Str::uuid()];
        foreach ([1,2] as $retry) {
            $this->post("/reservations/$ref/simulate",$payment)->assertRedirect(route('receipt',$ref));
        }
        $this->assertDatabaseCount('stay_payments',1);
        $this->assertDatabaseHas('stay_payments',['paisa'=>300000,'state'=>'simulated']);
        $this->assertDatabaseHas('bookings',['reference'=>$ref,'payment_status'=>'unpaid']);
        $this->actingAs(User::factory()->create())->post("/reservations/$ref/simulate",$payment)->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('receipt', $ref))->assertNotFound();
        $this->post('/booking/store', $request)->assertSessionHasErrors('room_id');
        $this->post(route('cancel', $ref), ['confirm' => 'on'])->assertNotFound();
        $this->actingAs($guest)->get('/reservations')->assertSee($ref);
        foreach ([1, 2] as $retry) {
            $this->post(route('cancel', $ref), ['confirm' => 'on'])->assertRedirect(route('receipt', $ref));
        }
        $this->assertDatabaseHas('stay_payments',['state'=>'reversed','paisa'=>-300000]);
        $this->assertDatabaseCount('unit_nights', 0);
        $this->assertDatabaseHas('bookings', ['stay_status' => 'cancelled']);
        $this->post('/booking/store', $request)->assertRedirect('/checkout');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/delete/room/'.$room->id)->assertStatus(405);
        $this->delete('/delete/room/'.$room->id)->assertStatus(409);
        $this->get('/booking/list')->assertOk()->assertSee($ref);
    }
}
