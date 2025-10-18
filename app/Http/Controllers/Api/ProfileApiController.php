<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileApiController extends Controller
{
    /**
     * GET /api/v1/profile
     * Kembalikan data karyawan + saldo cuti tahunan tahun berjalan.
     * QS opsional: ?year=2025
     */
    public function show(Request $request)
    {
        // --- rehydrate user supaya pasti Eloquent User ---
        $u = $request->user();
        if (! $u instanceof User) {
            $u = $u ? User::find($u->getAuthIdentifier()) : null;
        }
        abort_unless($u && $u->employee, 403, 'Hanya karyawan.');

        /** @var Employee $emp */
        $emp = $u->employee()->with([
            'division:id,name',
            'defaultLocation:id,code,name',
            'workGroup:id,name',
            'workShift:id,name,start_time,end_time',
        ])->first();

        // --- foto profile url (public disk) ---
        $photoUrl = null;
        if ($emp->photo_path) {
            try {
                $photoUrl = $emp->photo_path
                    ? asset('storage/' . ltrim($emp->photo_path, '/'))
                    : null;
            } catch (\Throwable $e) {
                // fallback kalau disk/url belum terset
                $photoUrl = asset('storage/' . ltrim($emp->photo_path, '/'));
            }
        }
        // --- saldo cuti tahunan (default kuota 12 per tahun) ---
        $year   = (int) ($request->integer('year') ?: now()->year);
        $quota  = 12;

        // total hari CT yang sudah APPROVED di tahun tsb
        $used = LeaveRequest::query()
            ->where('employee_id', $emp->id)
            ->where('type', 'CT')              // Cuti Tahunan
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->sum('days');

        // Catatan: kalau adjustment SD/CT/CTD ikut memengaruhi saldo, tambahkan logika di sini.
        $remaining = max(0, $quota - (int)$used);

        // --- riwayat singkat cuti approved (opsional untuk ditampilkan di tab riwayat) ---
        $recentApprovedLeaves = LeaveRequest::query()
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            ->orderByDesc('start_date')
            ->limit(10)
            ->get(['id', 'type', 'start_date', 'end_date', 'days', 'reason', 'status', 'approved_at']);

        return response()->json([
            'data' => [
                'user' => [
                    'id'       => $u->id,
                    'username' => $u->username,
                    'role'     => $u->role,
                    'is_active' => (bool) $u->is_active,
                ],
                'employee' => [
                    'id'          => $emp->id,
                    'nik'         => $emp->nik,
                    'full_name'   => $emp->full_name,
                    'position'    => $emp->position,
                    'hire_date'   => optional($emp->hire_date)->toDateString(),
                    'fire_date'   => optional($emp->fire_date)->toDateString(),
                    'photo_url'   => $photoUrl,
                    'division'    => $emp->division ? [
                        'id'   => $emp->division->id,
                        'name' => $emp->division->name,
                    ] : null,
                    'work_location' => $emp->defaultLocation ? [
                        'id'   => $emp->defaultLocation->id,
                        'code' => $emp->defaultLocation->code,
                        'name' => $emp->defaultLocation->name,
                    ] : null,
                    'work_group'  => $emp->workGroup ? [
                        'id'   => $emp->workGroup->id,
                        'code' => $emp->workGroup->code,
                        'name' => $emp->workGroup->name,
                    ] : null,
                    'work_shift'  => $emp->workShift ? [
                        'id'         => $emp->workShift->id,
                        'code'       => $emp->workShift->code,
                        'name'       => $emp->workShift->name,
                        'start_time' => (string) $emp->workShift->start_time,
                        'end_time'   => (string) $emp->workShift->end_time,
                    ] : null,
                ],
                'leave_balance' => [
                    'year'      => $year,
                    'quota'     => $quota,
                    'used'      => (int) $used,
                    'remaining' => (int) $remaining,
                ],
                'recent_leaves' => $recentApprovedLeaves->map(fn($l) => [
                    'id'          => $l->id,
                    'type'        => $l->type, // CT/CK
                    'start_date'  => (string) $l->start_date,
                    'end_date'    => (string) $l->end_date,
                    'days'        => (int) $l->days,
                    'reason'      => $l->reason,
                    'status'      => $l->status,
                    'approved_at' => optional($l->approved_at)->toDateTimeString(),
                ]),
            ]
        ]);
    }
}
