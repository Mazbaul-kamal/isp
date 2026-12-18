<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bangladesh divisions (8), districts (64) and upazilas (495), from database/data/bd-geo.json.
 */
class GeoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('upazilas')->exists()) {
            return;
        }

        /** @var array{divisions: list<array<string, mixed>>, districts: list<array<string, mixed>>, upazilas: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('data/bd-geo.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::table('divisions')->insert($data['divisions']);
        DB::table('districts')->insert($data['districts']);

        foreach (array_chunk($data['upazilas'], 200) as $chunk) {
            DB::table('upazilas')->insert($chunk);
        }
    }
}
