<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['dining','wellness','events','concierge'] as $service) {
            DB::table('hotel_settings')->insert(['key'=>'slots_'.$service,'value'=>'1']);
        }
    }
    public function down(): void
    {
        DB::table('hotel_settings')->whereIn('key',['slots_dining','slots_wellness','slots_events','slots_concierge'])->delete();
    }
};
