<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoRoomsSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        DB::transaction(function () {
            foreach ([
                ['Garden Twin', 3200, 2, 'Twin', 'multi_img/twin-main.jpg'],
                ['Courtyard Deluxe', 4800, 3, 'Queen', 'multi_img/Premier-Deluxe-Twin-main-Photo2.jpg'],
                ['Family Suite', 7200, 4, 'Two doubles', 'multi_img/Premier-Deluxe-Twin-main-Photo3.jpg'],
            ] as $index => [$name, $rate, $guests, $beds, $image]) {
                $type = RoomType::firstOrCreate(['name' => $name]);
                if (!$type->wasRecentlyCreated) {
                    continue;
                }
                $room = Room::create([
                    'roomtype_id' => $type->id, 'image' => $image, 'price' => $rate,
                    'room_capacity' => $guests, 'total_adult' => $guests, 'total_child' => 0,
                    'bed_style' => $beds, 'status' => 1, 'short_desc' => 'Sample accommodation for demonstration only.',
                ]);
                foreach ([1, 2] as $number) {
                    $room->room_numbers()->create([
                        'room_type_id' => $type->id, 'room_no' => 'DEMO-'.($index + 1).'0'.$number, 'status' => 'Active',
                    ]);
                }
            }
        });
    }
}
