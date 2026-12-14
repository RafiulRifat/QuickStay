<?php
namespace Tests\Feature;

use App\Models\Room;
use App\Services\Stay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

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
