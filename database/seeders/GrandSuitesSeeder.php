<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Facility;
use App\Models\MultiImage;

class GrandSuitesSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local','testing') && getenv('QUICKSTAY_SAMPLE_CATALOG')!=='yes') {
            return;
        }
        DB::transaction(function () {
            $catalog = [
                ['Superior King',8500,2,'King',32,'Garden','room-style-img1','Reading corner'],
                ['Deluxe Twin',10500,2,'Twin',38,'Courtyard','room-style-img2','Work desk'],
                ['Premium City View',13500,2,'King',42,'City','room-style-img3','Window seating'],
                ['Executive Club Room',17500,2,'Queen',46,'City','room-style-img4','Club lounge'],
                ['Junior Suite',22000,3,'King and sofa bed',60,'Garden','room-img1','Living area'],
                ['Executive Suite',32000,3,'King and sofa bed',78,'Skyline','room-img2','Separate lounge'],
                ['Presidential Suite',65000,4,'Two kings',135,'Skyline','room-details-img1','Private dining area'],
            ];
            foreach ($catalog as $i=>[$name,$rate,$adults,$bed,$size,$view,$image,$feature]) {
                $type=RoomType::firstOrCreate(compact('name'));
                if (!$type->wasRecentlyCreated) {
                    continue;
                }
                $room=Room::create([
                    'roomtype_id'=>$type->id,'price'=>$rate,'total_adult'=>$adults,'total_child'=>2,
                    'size'=>$size.' m²','view'=>$view,'room_capacity'=>$adults+2,'bed_style'=>$bed,
                    'image'=>'grand/'.$image.'.jpg','status'=>1,'short_desc'=>$feature,
                ]);
                foreach (['Wi-Fi','Air conditioning','Private bathroom',$feature] as $amenity) {
                    Facility::create(['rooms_id'=>$room->id,'facility_name'=>$amenity]);
                }
                foreach (['room-details-img3','room-style-img'.(($i+2)%4+1)] as $photo) {
                    MultiImage::create(['rooms_id'=>$room->id,'multi_img'=>'grand/'.$photo.'.jpg']);
                }
                foreach (range(1,$i===6?1:3) as $number) {
                    $room->room_numbers()->create(['room_type_id'=>$type->id,'room_no'=>($i+4).'0'.$number,'status'=>'Active']);
                }
            }
        });
    }
}
