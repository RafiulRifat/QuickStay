<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Hotel
{
    public static function setting(string $key, $default = null)
    {
        $settings = request()->attributes->get('hotel_settings');
        if ($settings === null) {
            $settings = DB::table('hotel_settings')->pluck('value', 'key');
            request()->attributes->set('hotel_settings', $settings);
        }
        return $settings[$key] ?? $default;
    }

    public static function log(string $event, $record): void
    {
        DB::table('hotel_log')->insert([
            'actor' => auth()->id(), 'event' => $event, 'record' => (string)$record, 'created_at' => now(),
        ]);
    }

    public static function can(string ...$departments): bool
    {
        $user = auth()->user();
        return $user && $user->status === 'active'
            && ($user->role === 'admin' || $user->department === 'manager' || in_array($user->department, $departments, true));
    }
}
