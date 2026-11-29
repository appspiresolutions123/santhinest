<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('properties')
            ->where('slug', 'casa-bloom')
            ->whereIn('address', ['Hafeezpet', 'Mathrusree'])
            ->update(['address' => 'Mathrusree Nagar, Miyapur, Hafeezpet']);
    }

    public function down(): void
    {
        // Property details may have been edited since this update ran.
    }
};
