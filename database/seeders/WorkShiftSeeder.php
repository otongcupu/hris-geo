<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class WorkShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $rows = [
            ['name' => '5HO', 'start_time' => '08:00:00', 'end_time' => '17:00:00'],
            ['name' => '5OB', 'start_time' => '07:00:00', 'end_time' => '16:00:00'],
            ['name' => '6GD1', 'start_time' => '08:00:00', 'end_time' => '16:00:00'],
            ['name' => '6GD2', 'start_time' => '08:00:00', 'end_time' => '13:00:00'],
        ];

        $payload = array_map(function ($r) use ($now) {
            return array_merge($r, ['created_at' => $now, 'updated_at' => $now]);
        }, $rows);

        DB::table('work_shifts')->upsert(
            $payload,
            ['name'],
            ['start_time', 'end_time', 'updated_at']
        );
    }
}
