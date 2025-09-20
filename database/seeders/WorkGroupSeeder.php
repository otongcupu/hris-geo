<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class WorkGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // Bitmask: Mon=1, Tue=2, Wed=4, Thu=8, Fri=16, Sat=32, Sun=64
        $rows = [
            ['name' => 'Senin-Jumat', 'work_days_mask' => 1 + 2 + 4 + 8 + 16],     // 31
            ['name' => 'Senin-Sabtu', 'work_days_mask' => 1 + 2 + 4 + 8 + 16 + 32], // 63
        ];

        $payload = array_map(function ($r) use ($now) {
            return array_merge($r, ['created_at' => $now, 'updated_at' => $now]);
        }, $rows);

        DB::table('work_groups')->upsert(
            $payload,
            ['name'],
            ['work_days_mask', 'updated_at']
        );
    }
}
