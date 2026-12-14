<?php
namespace Tests\Feature;

use App\Models\Room;
use App\Services\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_packages_apply_to_accommodation_and_cannot_stack(): void
    {
        $this->seed();
        $room=Room::first();
        $stay=Stay::from(['check_in'=>'2099-04-14','check_out'=>'2099-04-19']);
        $this->assertSame(1376000,$stay->quote($room,['plan'=>'boishakh'])['total']);
        $this->assertSame(1360000,$stay->quote($room,['plan'=>'extended'])['total']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $stay->quote($room,['plan'=>'extended','coupon'=>'DHAKA10']);
    }

    public function test_quote_prices_extras_and_enforces_child_capacity(): void
    {
        $this->seed();
        $room = Room::first();
        $stay = Stay::from(['check_in'=>'2099-01-10','check_out'=>'2099-01-12','persion'=>2,'children'=>2]);
        $this->assertSame([], $stay->units($room));
        $this->assertSame(1136000, $stay->quote($room, ['coupon'=>'DHAKA10','plan'=>'breakfast','extras'=>['Airport pickup']])['total']);
        $this->assertSame(576000, $stay->quote($room, ['plan'=>'advance'])['total']);
    }
}
