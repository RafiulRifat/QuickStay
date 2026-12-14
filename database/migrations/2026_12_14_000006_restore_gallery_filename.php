<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('multi_images','multi_img')) {
            Schema::table('multi_images',fn(Blueprint $t)=>$t->string('multi_img')->nullable());
        }
    }
    // Retain filenames on rollback. Some historic databases already have this column.
    public function down(): void {}
};
