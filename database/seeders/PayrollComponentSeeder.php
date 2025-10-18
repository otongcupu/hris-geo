<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PayrollComponent;

class PayrollComponentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $def = [
            // ADDITION
            ['BASIC',         'Gaji Pokok',           'addition', true, false, 10],
            ['TJ_FUNGSIONAL', 'Tj. Fungsional',       'addition', true, false, 20],
            ['TJ_TRANSPORT',  'Tj. Transport',        'addition', true, false, 30],
            ['TJ_KOS',        'Tj. Kos',              'addition', true, false, 40],
            ['TJ_HARIAN',     'Tj. Harian',           'addition', true, false, 50],
            ['TJ_LAIN',       'Tj. Lain',             'addition', true, false, 60],
            ['KOMISI_THP',    'Komisi incl. THP',     'addition', true, false, 70],
            ['BONUS',         'Bonus',                'addition', true, false, 80],
            ['OVERTIME',      'Lembur',               'addition', true, true,  90], // dihitung otomatis

            // REDUCTION
            ['POT_PIUTANG',   'Pot. Piutang',         'reduction', true, false, 10],
            ['POT_MANGKIR',   'Pot. Mangkir (MK/CTD)', 'reduction', true, true,  20], // auto
            ['BPJS_TK',       'Pot. BPJS TK',         'reduction', true, true,  30], // auto
            ['BPJS_KES',      'Pot. BPJS Kes',        'reduction', true, true,  40], // auto
            ['POT_PPH',       'Pot. PPh',             'reduction', true, true,  50], // bisa auto/manual nanti
            ['POT_PINJAMAN',  'Pot. Iuran / Pinjaman', 'reduction', true, false, 60],
            ['POT_LATE',      'Pot. Keterlambatan',   'reduction', true, true,  70], // denda tier
            // slot tambahan
            ['WAGE_18',       'Wage #18',             'reduction', false, false, 180],
            ['WAGE_19',       'Wage #19',             'reduction', false, false, 190],
            ['WAGE_20',       'Wage #20',             'reduction', false, false, 200],

            // CUSTOM (tampil kolom kanan)
            ['CUSTOM_10',     'Wage #10',             'custom', true, false, 10],
            ['CUSTOM_22',     'Wage #22',             'custom', false, false, 22],
            ['CUSTOM_23',     'Wage #23',             'custom', false, false, 23],
            ['CUSTOM_24',     'Wage #24',             'custom', false, false, 24],
            ['CUSTOM_25',     'Wage #25',             'custom', false, false, 25],
            ['CUSTOM_27',     'Wage #27',             'custom', false, false, 27],
            ['CUSTOM_28',     'Wage #28',             'custom', false, false, 28],
            ['CUSTOM_29',     'Wage #29',             'custom', false, false, 29],
            ['CUSTOM_30',     'Wage #30',             'custom', true, false,  30],
        ];

        foreach ($def as [$code, $name, $cat, $show, $calc, $sort]) {
            PayrollComponent::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'category' => $cat, 'default_show_on_slip' => $show, 'default_is_calculated' => $calc, 'sort_order' => $sort]
            );
        }
    }
}
