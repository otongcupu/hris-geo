<?php

namespace App\Http\Controllers;

use App\Http\Requests\OvertimeStoreRequest;
use App\Models\OvertimeRequest;
use App\Services\OvertimeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OvertimeController extends Controller
{
    public function __construct(private OvertimeService $svc)
    {
        $this->middleware('auth');
    }

    private function isAdminOrHr(): bool
    {
        $u = Auth::user();
        return $u && in_array($u->role, ['admin', 'hr']);
    }

    /** List */
    public function index(Request $request)
    {
        $user = Auth::user();
        $emp  = $user->employee;

        $q = OvertimeRequest::with(['employee', 'approver'])
            ->orderByDesc('start_at');

        // employee hanya lihat miliknya
        if (!$this->isAdminOrHr()) {
            abort_unless($emp, 403);
            $q->where('employee_id', $emp->id);
        } else {
            // filter opsional
            if ($request->filled('status')) {
                $q->where('status', $request->string('status'));
            }
            if ($request->filled('from')) {
                $q->whereDate('start_at', '>=', $request->date('from'));
            }
            if ($request->filled('to')) {
                $q->whereDate('start_at', '<=', $request->date('to'));
            }
        }

        $rows = $q->paginate(15)->withQueryString();

        return view('overtimes.index', compact('rows'));
    }

    /** Form create (employee) */
    public function create()
    {
        abort_unless(Auth::user()->employee, 403);
        return view('overtimes.create');
    }

    /** Simpan pengajuan (employee) */
    public function store(OvertimeStoreRequest $request)
    {
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 403);

        $start = Carbon::parse($request->input('start_at'));
        $end   = Carbon::parse($request->input('end_at'));

        // untuk versi awal: wajib hari yang sama
        abort_if($start->toDateString() !== $end->toDateString(), 422, 'Untuk sementara, lembur harus pada tanggal yang sama.');

        $hours = $this->svc->computeHours($start, $end);
        abort_if($hours <= 0, 422, 'Durasi lembur tidak valid.');

        $dayType   = $this->svc->resolveDayType($emp, $start->copy()); // cek based on tanggal start
        $multiplier = $this->svc->multiplierFor($dayType);
        $payable   = round($hours * $multiplier, 2);

        $ot = OvertimeRequest::create([
            'employee_id'   => $emp->id,
            'start_at'      => $start,
            'end_at'        => $end,
            'day_type'      => $dayType,
            'multiplier'    => $multiplier,
            'hours'         => $hours,
            'payable_hours' => $payable,
            'reason'        => $request->input('reason'),
            'status'        => 'pending',
        ]);

        return redirect()->route('overtimes.index')->with('ok', 'Pengajuan lembur tersimpan.');
    }

    /** Approve (hr/admin) */
    public function approve(OvertimeRequest $overtime)
    {
        abort_unless($this->isAdminOrHr(), 403);

        if ($overtime->status !== 'pending') {
            return back()->with('warn', 'Hanya pengajuan pending yang bisa di-approve.');
        }

        $overtime->update([
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('ok', 'Lembur disetujui.');
    }

    /** Reject (hr/admin) */
    public function reject(OvertimeRequest $overtime)
    {
        abort_unless($this->isAdminOrHr(), 403);

        if ($overtime->status !== 'pending') {
            return back()->with('warn', 'Hanya pengajuan pending yang bisa di-reject.');
        }

        $overtime->update([
            'status'      => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('ok', 'Lembur ditolak.');
    }

    /** (Opsional) Hapus/cancel (employee hanya boleh jika pending miliknya) */
    public function destroy(OvertimeRequest $overtime)
    {
        $user = Auth::user();
        if ($this->isAdminOrHr()) {
            $overtime->delete();
            return back()->with('ok', 'Data dihapus.');
        }

        abort_unless($user->employee && $overtime->employee_id === $user->employee->id, 403);
        abort_if($overtime->status !== 'pending', 422, 'Tidak dapat menghapus pengajuan yang sudah diproses.');
        $overtime->delete();
        return back()->with('ok', 'Pengajuan dibatalkan.');
    }
}
