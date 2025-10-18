<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\WorkdayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OvertimeApiController extends Controller
{
    public function __construct(private WorkdayService $workday)
    {
        // routes sudah diproteksi auth:sanctum di routes/api.php
    }

    /**
     * List overtime saya (filterable, paginated)
     * QS: ?from=YYYY-MM-DD&to=YYYY-MM-DD&status=pending|approved|rejected&page=1
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $q = OvertimeRequest::where('employee_id', $emp->id)
            ->orderByDesc('start_at');

        if ($request->filled('from')) {
            $q->where('start_at', '>=', Carbon::parse($request->input('from'))->startOfDay());
        }
        if ($request->filled('to')) {
            $q->where('end_at', '<=', Carbon::parse($request->input('to'))->endOfDay());
        }
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }

        $list = $q->paginate(20);

        return response()->json([
            'data' => $list->items(),
            'meta' => [
                'current_page' => $list->currentPage(),
                'per_page'     => $list->perPage(),
                'total'        => $list->total(),
            ],
        ]);
    }

    /**
     * Ajukan lembur (employee)
     * - hitung hours, multiplier, payable_hours
     * - set day_type otomatis: normal/holiday
     * - optional: same-day only
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at'   => ['required', 'date', 'after:start_at'],
            'reason'   => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403, 'Hanya karyawan.');

        $start = Carbon::parse($data['start_at']);
        $end   = Carbon::parse($data['end_at']);

        // (opsional) batasi same-day only
        $sameDayOnly = true;
        if ($sameDayOnly) {
            abort_if(!$start->isSameDay(now()) || !$end->isSameDay(now()), 422, 'Pengajuan lembur hanya untuk hari ini.');
        }

        // Tentukan hari kerja vs libur
        $isWorkingDay = $this->workday->isWorkingDay($emp, $start->toDateString()); // implementasi sudah ada di service kamu
        $dayType = $isWorkingDay ? 'normal' : 'holiday';

        // Jam lembur (desimal jam, 2 digit)
        $minutes = $start->diffInMinutes($end);
        abort_if($minutes <= 0, 422, 'Durasi lembur tidak valid.');
        $hours = round($minutes / 60, 2);

        $multiplier = $dayType === 'holiday' ? 2.00 : 1.50;
        $payable    = round($hours * $multiplier, 2);

        $ot = OvertimeRequest::create([
            'employee_id'   => $emp->id,
            'start_at'      => $start,
            'end_at'        => $end,
            'day_type'      => $dayType,           // normal|holiday
            'multiplier'    => $multiplier,
            'hours'         => $hours,
            'payable_hours' => $payable,
            'reason'        => $data['reason'] ?? null,
            'status'        => 'pending',
        ]);

        return response()->json([
            'message' => 'Pengajuan lembur dibuat.',
            'data'    => $ot,
        ], 201);
    }

    /**
     * Approve lembur (HR/Admin)
     */
    public function approve(Request $request, int $id)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        abort_unless($user && in_array($user->role, ['admin', 'hr']), 403);

        $ot = OvertimeRequest::findOrFail($id);
        abort_if($ot->status !== 'pending', 422, 'Hanya pengajuan pending yang bisa di-approve.');

        $ot->status = 'approved';
        $ot->approved_by = $user->id;
        $ot->approved_at = now();
        $ot->save();

        return response()->json(['message' => 'Lembur disetujui.', 'data' => $ot]);
    }

    /**
     * Reject lembur (HR/Admin)
     */
    public function reject(Request $request, int $id)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        abort_unless($user && in_array($user->role, ['admin', 'hr']), 403);

        $ot = OvertimeRequest::findOrFail($id);
        abort_if($ot->status !== 'pending', 422, 'Hanya pengajuan pending yang bisa di-reject.');

        $ot->status = 'rejected';
        $ot->approved_by = $user->id;
        $ot->approved_at = now();
        $ot->save();

        return response()->json(['message' => 'Lembur ditolak.', 'data' => $ot]);
    }
}
