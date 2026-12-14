<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_catalog_is_repeatable_and_searchable(): void
    {
        $this->seed(\Database\Seeders\GrandSuitesSeeder::class);
        $this->seed(\Database\Seeders\GrandSuitesSeeder::class);
        $this->assertDatabaseCount('rooms',7);
        $this->assertDatabaseCount('room_numbers',19);
        $this->get('/room/details/1')->assertOk()->assertSee('32 m²')->assertSee('room-style-img1.jpg');
        $this->get('/bookings?check_in=2099-03-01&check_out=2099-03-02&amenity=Work%20desk&budget=10500')
            ->assertOk()->assertSee('Deluxe Twin')->assertDontSee('Superior King');
    }

    public function test_date_change_rechecks_quote_and_rolls_back_inventory_conflicts(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create());
        $this->post('/booking/store',['room_id'=>1,'number_of_rooms'=>2,'check_in'=>'2099-04-01','check_out'=>'2099-04-03']);
        $reference=session('book_date.reference');
        $this->post('/checkout',compact('reference')+['name'=>'Example','phone'=>'01700000000','terms'=>'on']);
        $url='/reservations/'.$reference.'/dates';
        $data=['check_in'=>'2099-04-02','check_out'=>'2099-04-05'];
        $data['accept']=$this->post($url,$data)->assertOk()->viewData('digest');
        $this->post($url,['accept'=>'wrong']+$data)->assertStatus(409);
        $this->post($url,$data)->assertRedirect(route('receipt',$reference));
        $this->assertDatabaseCount('unit_nights',6);
        $data=['check_in'=>'2099-04-10','check_out'=>'2099-04-11'];
        $data['accept']=$this->post($url,$data)->viewData('digest');
        Booking::create(['rooms_id'=>1,'check_in'=>'2099-04-10','check_out'=>'2099-04-11']);
        $this->post($url,$data)->assertStatus(409);
        $this->assertDatabaseCount('unit_nights',6);
        $this->assertDatabaseHas('bookings',['reference'=>$reference,'check_in'=>'2099-04-02']);
    }

    public function test_opt_in_confirmation_is_queued_once_for_a_verified_guest(): void
    {
        config(['services.hotel.confirmations'=>true]);
        $this->seed();
        $this->actingAs(User::factory()->create());
        $this->post('/booking/store',['room_id'=>1,'check_in'=>'2099-05-10','check_out'=>'2099-05-11']);
        $data=['name'=>'Demo','terms'=>'on','reference'=>session('book_date.reference'),'phone'=>'01700000000'];
        $this->post('/checkout',$data)->assertRedirect();
        $this->post('/checkout',$data)->assertRedirect();
        $this->assertDatabaseCount('jobs',1);
    }

    public function test_venue_limits_and_staff_scope(): void
    {
        $this->seed();
        foreach (['dining','events','concierge','wellness'] as $service) {
            $this->get('/services/'.$service)->assertOk();
        }
        $guest=User::factory()->create();
        $data=['day'=>'2099-03-01','selection'=>'Spa · 60 minute massage','party'=>2,'slot'=>'10:00','amount'=>1];
        $this->actingAs($guest)->post('/services/wellness',$data)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('8,400.00');
        $this->get('/operations')->assertForbidden();
        $this->post('/orders/1',['state'=>'approved'])->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/services/wellness',$data)->assertSessionHasErrors('slot');
        $this->actingAs(User::factory()->create(['department'=>'dining']))->get('/operations')->assertOk()->assertDontSee('60 minute massage');
        $this->post('/orders/1',['state'=>'approved'])->assertForbidden();
        $this->actingAs(User::factory()->create(['department'=>'wellness']))->post('/orders/1',['state'=>'approved'])->assertRedirect();
        $this->post('/orders/1',['state'=>'declined'])->assertStatus(409);
        $this->assertDatabaseHas('hotel_orders',['state'=>'approved','amount'=>840000]);
    }

    public function test_saved_rooms_review_ownership_and_publication(): void
    {
        $this->seed();
        $guest=User::factory()->create();
        $this->actingAs($guest)->post('/saved/1')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('Garden Twin');
        $this->delete('/saved/1');
        $this->assertDatabaseCount('saved_rooms',0);
        $stay=Booking::create(['reference'=>(string)Str::uuid(),'stay_status'=>'confirmed','user_id'=>$guest->id]);
        $url='/reservations/'.$stay->reference.'/review';
        $data=['stars'=>5,'comment'=>'Test-only review'];
        $this->post($url,$data)->assertNotFound();
        $stay->update(['stay_status'=>'checked_out']);
        $this->actingAs(User::factory()->create())->post($url,$data)->assertNotFound();
        $this->actingAs($guest)->post($url,$data)->assertRedirect();
        $this->post($url,$data)->assertRedirect();
        $this->assertDatabaseCount('stay_reviews',1);
        $this->get('/')->assertDontSee('Test-only review');
        $this->actingAs(User::factory()->create(['role'=>'admin']))->post('/operations/reviews/1',['published'=>1])->assertRedirect();
        $this->get('/')->assertSee('Test-only review');
    }

    public function test_inventory_permissions_cash_export_and_maintenance(): void
    {
        $this->seed();
        $owner=User::factory()->create(['role'=>'admin']);
        $this->actingAs($owner)->get('/operations')->assertOk()->assertSee('Active rooms');
        $this->get('/operations/cash.csv')->assertOk();
        $this->post('/operations/rooms/1',['condition'=>'maintenance'])->assertRedirect();
        $this->getJson('/check_room_availability?room_id=1&check_in=2099-03-01&check_out=2099-03-02')->assertJson(['available_room'=>1]);
        $this->actingAs(User::factory()->create(['department'=>'housekeeping']))->get('/operations')->assertOk()->assertDontSee('Cash collections');
        $this->post('/operations/rooms/1',['condition'=>'ready'])->assertForbidden();
        $this->get('/operations/cash.csv')->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'admin','status'=>'inactive']))->get('/operations')->assertForbidden();
    }

    public function test_staff_can_book_a_walk_in_without_creating_an_account(): void
    {
        $this->seed();
        $data=['room_id'=>1,'channel'=>'walk_in','check_in'=>now('Asia/Dhaka')->toDateString(),'check_out'=>now('Asia/Dhaka')->addDay()->toDateString()];
        $this->actingAs(User::factory()->create())->post('/booking/store',$data)->assertForbidden();
        $this->actingAs(User::factory()->create(['department'=>'reception']))->post('/booking/store',$data)->assertRedirect('/checkout');
        $ref=session('book_date.reference');
        $this->post('/checkout',['name'=>'Example','phone'=>'01700000000','terms'=>'on','reference'=>$ref])->assertRedirect('/booking/list');
        $this->assertDatabaseHas('bookings',['channel'=>'walk_in','user_id'=>null]);
        $this->get('/booking/list')->assertSee('Example');
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->post('/operations/rooms/1',['condition'=>'maintenance'])->assertStatus(409);
        $url='/staff/reservations/'.$ref;
        foreach (['arrive','collect','depart','refund'] as $action) {
            $this->post($url,compact('action'))->assertRedirect('/booking/list');
        }
        $this->assertDatabaseHas('room_numbers',['id'=>1,'condition'=>'cleaning']);
        $this->post($url,['action'=>'refund'])->assertStatus(409);
    }
}
