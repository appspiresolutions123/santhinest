<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->json('nearby_places')->nullable()->after('house_rules');
        });

        DB::table('properties')
            ->where('slug', 'casa-bloom')
            ->update(['nearby_places' => json_encode([['name' => 'Calvary Church', 'distance' => '200 m']])]);
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            $table->dropColumn('nearby_places');
        });
    }
};
