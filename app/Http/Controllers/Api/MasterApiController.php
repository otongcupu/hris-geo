<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PresenceCode;
use Illuminate\Http\Request;

class MasterApiController extends Controller
{
    /**
     * Konfigurasi umum yg dibutuhkan aplikasi mobile.
     * (Bebas auth → sesuai routes kamu)
     */
    public function config(Request $request)
    {
        // Kalau kamu simpan window CI/CO di service, bisa tarik dari sana.
        // Di sini kita expose nilai default sesuai brief:
        $presenceWindow = [
            'check_in_from'   => '04:00:00',
            'check_in_until'  => '11:59:59',
            'check_out_from'  => '12:00:00',
            'check_out_until' => '23:59:59',
        ];

        return response()->json([
            'timezone' => config('app.timezone', 'Asia/Jakarta'),
            'presence' => [
                'window' => $presenceWindow,
                'late_mark' => '08:01:00',     // threshold DT
            ],
            'uploads'  => [
                'photo_max_mb' => 4,
                'photo_mimes'  => ['jpg', 'jpeg', 'png'],
                'public_base'  => url('storage'), // supaya klien bisa rakit URL manual jika perlu
            ],
            // Tambahan referensi ringan jika diperlukan di mobile:
            'version'  => [
                'api'     => 'v1',
                'backend' => app()->version(),
            ],
        ]);
    }

    /**
     * Daftar kode presensi (legend) untuk render badge di UI mobile.
     * Ambil dari tabel presence_codes.
     */
    public function presenceCodes(Request $request)
    {
        // Sesuaikan nama kolom dengan skema kamu:
        // misalnya: code, name/label, color/badge_color, is_payable
        $codes = PresenceCode::query()
            ->orderBy('code')
            ->get(['code', 'label', 'badge_color', 'is_payable']); // ← ganti kolom kalau beda

        // Normalisasi payload agar stabil di klien
        $data = $codes->map(function ($c) {
            return [
                'code'        => $c->code,                 // e.g. IN, DT, MK, ...
                'label'        => $c->label,                 // e.g. "Masuk Kerja"
                'badge_color' => $c->badge_color ?? null,  // e.g. 'success','warning','danger','light'
                'is_payable'  => (bool) $c->is_payable,    // apakah dihitung hadir (gaji)
            ];
        })->values();

        return response()->json(['data' => $data]);
    }
}
