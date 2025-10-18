<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\WorkdayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LeaveApiController extends Controller
{
    public function __construct(private WorkdayService $workday)
    {
        // semua route sudah di group auth:sanctum pada routes/api.php
    }

    /**
     * List pengajuan cuti saya (filter optional).
     * QS: ?from=YYYY-MM-DD&to=YYYY-MM-DD&type=CT|CK&status=pending|approved|rejected&page=1
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $q = LeaveRequest::where('employee_id', $emp->id)->orderByDesc('start_date');

        if ($request->filled('from')) {
            $q->whereDate('start_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('end_date', '<=', $request->date('to'));
        }
        if ($request->filled('type')) {
            $q->where('type', $request->string('type'));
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
     * Ajukan cuti baru (CT/CK).
     * - CT wajib H-7
     * - Hitung hari kerja (work group + libur nasional)
     * - (Opsional) validasi kuota CT jika ingin dibatasi
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type'       => ['required', Rule::in(['CT', 'CK'])],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403, 'Hanya karyawan.');

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end   = Carbon::parse($data['end_date'])->endOfDay();

        // Aturan H-7 untuk CT
        if ($data['type'] === 'CT') {
            abort_if($start->lt(now()->startOfDay()->addDays(7)), 422, 'Cuti tahunan minimal H-7.');
        }

        // Hitung hari kerja (menghormati work group + holiday table)
        $days = $this->workday->countWorkingDays($emp, $start, $end);

        // (Opsional) cek kuota CT 12 hari/tahun
        if ($data['type'] === 'CT') {
            $year = (int) $start->year;
            $used = LeaveRequest::where('employee_id', $emp->id)
                ->where('type', 'CT')
                ->where('status', 'approved')
                ->whereYear('start_date', $year)
                ->sum('days');
            $quota = 12;
            abort_if(($used + $days) > $quota, 422, "Kuota cuti tahunan tidak mencukupi. Terpakai: {$used} dari {$quota}.");
        }

        $leave = LeaveRequest::create([
            'employee_id' => $emp->id,
            'type'        => $data['type'],        // CT atau CK
            'start_date'  => $start->toDateString(),
            'end_date'    => $end->toDateString(),
            'days'        => $days,
            'reason'      => $data['reason'] ?? null,
            'status'      => 'pending',            // atau 'submitted' sesuai enum-mu
        ]);

        return response()->json([
            'message' => "Pengajuan dibuat. Lama cuti: {$days} hari kerja.",
            'data'    => $leave,
        ], 201);
    }

    /**
     * Perbarui pengajuan (hanya jika masih pending).
     * Aturan sama dengan store.
     */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'type'       => ['required', Rule::in(['CT', 'CK'])],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $leave = LeaveRequest::where('employee_id', $emp->id)->whereKey($id)->firstOrFail();
        abort_if($leave->status !== 'pending', 422, 'Tidak dapat mengubah pengajuan yang sudah diproses.');

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end   = Carbon::parse($data['end_date'])->endOfDay();

        if ($data['type'] === 'CT') {
            abort_if($start->lt(now()->startOfDay()->addDays(7)), 422, 'Cuti tahunan minimal H-7.');
        }

        $days = $this->workday->countWorkingDays($emp, $start, $end);

        if ($data['type'] === 'CT') {
            $year = (int) $start->year;
            $used = LeaveRequest::where('employee_id', $emp->id)
                ->where('type', 'CT')
                ->where('status', 'approved')
                ->whereYear('start_date', $year)
                ->sum('days');

            // Kurangi yang ini (kalau sebelumnya CT & pending, ‘days’ lama belum mengurangi used karena belum approved)
            $quota = 12;
            abort_if(($used + $days) > $quota, 422, "Kuota cuti tahunan tidak mencukupi. Terpakai: {$used} dari {$quota}.");
        }

        $leave->update([
            'type'       => $data['type'],
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
            'days'       => $days,
            'reason'     => $data['reason'] ?? null,
        ]);

        return response()->json([
            'message' => "Pengajuan diperbarui. Lama cuti: {$days} hari kerja.",
            'data'    => $leave,
        ]);
    }

    /**
     * Batalkan pengajuan (hanya jika masih pending).
     * Jika enum status punya 'canceled', pakai itu; kalau tidak, set 'rejected' dengan keterangan.
     */
    public function cancel(Request $request, int $id)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $leave = LeaveRequest::where('employee_id', $emp->id)->whereKey($id)->firstOrFail();
        abort_if($leave->status !== 'pending', 422, 'Hanya pengajuan pending yang bisa dibatalkan.');

        // Jika tabelmu memiliki enum 'canceled', ganti baris di bawah menjadi: $leave->status = 'canceled';
        $leave->status = 'rejected';
        $leave->reason = trim(($leave->reason ? $leave->reason . ' ' : '') . '(dibatalkan oleh pemohon)');
        $leave->save();

        return response()->json(['message' => 'Pengajuan dibatalkan.', 'data' => $leave]);
    }
}
