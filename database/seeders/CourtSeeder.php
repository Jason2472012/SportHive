<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@sporthive.id'],
            [
                'name' => 'Budi Santoso',
                'password' => bcrypt('password123'),
                'role' => 'VENUE_OWNER',
                'phone' => '081234567890',
            ]
        );

        $venue = Venue::firstOrCreate(
            ['name' => 'SportHive Arena Utama'],
            [
                'owner_id' => $owner->id,
                'address' => 'Jl. Pemuda No. 88, Rawamangun',
                'city' => 'Jakarta Timur',
                'description' => 'Kompleks olahraga modern dengan fasilitas lengkap dan standar turnamen internasional.',
                'validation_status' => 'APPROVED',
            ]
        );

        $badmintonSport = Sport::firstOrCreate(
            ['name' => 'Badminton'],
            ['is_active' => true]
        );

        $futsalSport = Sport::firstOrCreate(
            ['name' => 'Futsal'],
            ['is_active' => true]
        );

        $padelSport = Sport::firstOrCreate(
            ['name' => 'Padel'],
            ['is_active' => true]
        );

        $tennisSport = Sport::firstOrCreate(
            ['name' => 'Tennis'],
            ['is_active' => true]
        );

        $courts = [
            [
                'name' => 'Lapangan Badminton Vinyl A',
                'venue_id' => $venue->id,
                'sport_id' => $badmintonSport->id,
                'hourly_rate' => 85000,
                'is_active' => true,
                'open_time' => '07:00:00',
                'close_time' => '23:00:00',
                'description' => 'Karpet vinyl BWF Grade 1, pencahayaan LED anti-glare, dan pendingin ruangan tribun.',
            ],
            [
                'name' => 'Lapangan Futsal Interlock 1',
                'venue_id' => $venue->id,
                'sport_id' => $futsalSport->id,
                'hourly_rate' => 150000,
                'is_active' => true,
                'open_time' => '08:00:00',
                'close_time' => '24:00:00',
                'description' => 'Lantai modular interlock shock absorption, jaring pengaman keliling, dan papan skor digital.',
            ],
            [
                'name' => 'Padel Court Panorama Pro',
                'venue_id' => $venue->id,
                'sport_id' => $padelSport->id,
                'hourly_rate' => 250000,
                'is_active' => true,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
                'description' => 'Dinding kaca tempered 12mm panoramic view, rumput monofilamen WPT approved, dan lighting premium.',
            ],
            [
                'name' => 'Tennis Hard Court Center',
                'venue_id' => $venue->id,
                'sport_id' => $tennisSport->id,
                'hourly_rate' => 175000,
                'is_active' => true,
                'open_time' => '06:00:00',
                'close_time' => '21:00:00',
                'description' => 'Permukaan acrylic hard court cushioned ITF Medium-Fast, drainase cepat, dan floodlight 1000 lux.',
            ],
        ];

        foreach ($courts as $courtData) {
            Court::updateOrCreate(
                [
                    'venue_id' => $courtData['venue_id'],
                    'name' => $courtData['name'],
                ],
                $courtData
            );
        }
    }
}
