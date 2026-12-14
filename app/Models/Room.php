<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;
    protected $guarded = [];
    public function getPhotoUrlAttribute(): string
    {
        return self::photoPath($this->image);
    }

    public static function photoPath(?string $photo, bool $gallery=false): string
    {
        if (str_starts_with($photo??'','grand/')) {
            return asset('frontend/assets/img/room/'.basename($photo));
        }
        return asset('upload/roomimg/'.($gallery?'multi_img/':'').$photo);
    }

    public function type()
{
    return $this->belongsTo(RoomType::class, 'roomtype_id');


}



public function room_numbers(){
    return $this->hasMany(RoomNumber::class, 'rooms_id')->where('status','Active');
}


}
