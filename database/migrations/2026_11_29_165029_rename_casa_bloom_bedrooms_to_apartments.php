<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rooms')
            ->whereIn('property_id', DB::table('properties')->where('slug', 'casa-bloom')->select('id'))
            ->whereIn('name', ['Bedroom 1', 'Bedroom 2'])
            ->eachById(function (object $room): void {
                DB::table('rooms')->where('id', $room->id)->update([
                    'name' => str_replace('Bedroom', 'Apartment', $room->name),
                    'description' => $room->description === null ? null : str_replace(
                        ['A calm, sunlit bedroom', 'A cosy second bedroom'],
                        ['A calm, sunlit apartment', 'A cosy second apartment'],
                        $room->description,
                    ),
                ]);
            });
    }

    public function down(): void
    {
        // Room details may have been edited since this update ran.
    }
};
