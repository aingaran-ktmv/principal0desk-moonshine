<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure user with id 2 exists
        $user = DB::table('users')->where('id', 2)->first();
        if (!$user) {
            DB::table('users')->insert([
                'id' => 2,
                'name' => 'Seeder User',
                'email' => 'seeder2@example.com',
                'password' => Hash::make('password'),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }

        DB::table('schools')->insert([
            [
                'school_no' => 'SCH001',
                'school_census_no' => 'CEN001',
                'school_name_en' => 'Central College',
                'school_name_ta' => 'மத்திய கல்லூரி',
                'school_name_si' => 'මධ්‍ය විද්‍යාලය',
                'school_type' => '1AB',
                'school_category' => 'national',
                'division' => 'North',
                'zone' => 'Zone 1',
                'district' => 'District 1',
                'province' => 'Province 1',
                'address' => '123 Main St',
                'phone' => '0123456789',
                'email' => 'info@central.edu',
                'website' => 'https://central.edu',
                'established_year' => 1980,
                'geo_lat' => 7.12345678,
                'geo_lng' => 80.12345678,
                'school_map_url' => 'https://maps.google.com/?q=Central+College',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
                'deleted_at' => null,
            ],
            // Add more sample schools as needed
        ]);
    }
}
