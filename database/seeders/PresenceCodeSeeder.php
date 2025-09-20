<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PresenceCodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $rows = [
            // code, label, badge_color, is_payable
            ['code' => 'MK',  'label' => 'Mangkir',                 'badge_color' => 'red',    'is_payable' => false],
            ['code' => 'CTD', 'label' => 'Cuti Tidak Dibayar',      'badge_color' => 'red',    'is_payable' => false],

            ['code' => 'IN',  'label' => 'Masuk Kerja',             'badge_color' => 'green',  'is_payable' => true],
            ['code' => 'SD',  'label' => 'Sakit dengan Surat Dokter', 'badge_color' => 'green', 'is_payable' => true],
            ['code' => 'CT',  'label' => 'Cuti Tahunan',            'badge_color' => 'green',  'is_payable' => true],
            ['code' => 'CK',  'label' => 'Cuti Khusus',             'badge_color' => 'green',  'is_payable' => true],
            ['code' => 'DLK', 'label' => 'Dinas Luar Kota',         'badge_color' => 'green',  'is_payable' => true],

            ['code' => 'TCK', 'label' => 'Tidak Check-out',         'badge_color' => 'yellow', 'is_payable' => true],
            ['code' => 'TCM', 'label' => 'Tidak Check-in',          'badge_color' => 'yellow', 'is_payable' => true],
            ['code' => 'DT',  'label' => 'Datang Terlambat',        'badge_color' => 'yellow', 'is_payable' => true],
            ['code' => 'IDT', 'label' => 'Izin Datang Terlambat',   'badge_color' => 'yellow', 'is_payable' => true],
            ['code' => 'PA',  'label' => 'Pulang Awal',             'badge_color' => 'yellow', 'is_payable' => true],
            ['code' => 'IPA', 'label' => 'Izin Pulang Awal',        'badge_color' => 'yellow', 'is_payable' => true],

            ['code' => 'HB',  'label' => 'Hari Besar Nasional',     'badge_color' => 'white',  'is_payable' => true],
            ['code' => 'OF',  'label' => 'Hari Libur',              'badge_color' => 'white',  'is_payable' => true],
        ];

        // upsert by unique key 'code'
        $payload = array_map(function ($r) use ($now) {
            return array_merge($r, ['created_at' => $now, 'updated_at' => $now]);
        }, $rows);

        DB::table('presence_codes')->upsert(
            $payload,
            ['code'],
            ['label', 'badge_color', 'is_payable', 'updated_at']
        );
    }
}
