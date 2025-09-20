<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeaveRequestRequest;
use App\Models\{LeaveRequest, Employee};
use App\Services\LeaveApprovalService;
use App\Services\WorkdayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveApprovalService $svc)
    {
        $this->middleware('auth');
    }

    private function ensureAdmin(): void
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr', 'employee']), 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();
        $user = Auth::user();
        $isAdminOrHr = in_array($user->role, ['admin', 'hr']);

        $q      = trim($request->get('q', ''));
        $type   = $request->get('type');      // CT/CK
        $status = $request->get('status');    // pending/approved/rejected
        $empId  = $isAdminOrHr ? $request->get('employee_id') : optional($user->employee)->id;

        $items = LeaveRequest::with(['employee'])
            ->when(!$isAdminOrHr, fn($qq) => $qq->where('employee_id', $empId))
            ->when($empId,  fn($qq) => $qq->where('employee_id', $empId))
            ->when($type,   fn($qq) => $qq->where('type', $type))
            ->when($status, fn($qq) => $qq->where('status', $status))
            ->when($q && $isAdminOrHr, fn($qq) => $qq->whereHas('employee', function ($e) use ($q) {
                $e->where('full_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
            }))
            ->orderByDesc('id')
            ->paginate(12)->withQueryString();

        $employees = $isAdminOrHr ? Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']) : collect();

        return view('leaves.index', compact('items', 'isAdminOrHr', 'employees', 'q', 'type', 'status', 'empId'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        // employee mengajukan
        $emp = optional(Auth::user())->employee;
        abort_unless($emp, 403, 'Hanya karyawan yang dapat mengajukan cuti.');

        return view('leaves.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LeaveRequestRequest $request, WorkdayService $workday)
    {
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 403, 'Hanya karyawan.');

        $data = $request->validate([
            'type'       => ['required', 'in:CT,CK'], // sesuaikan kalau enum lain
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ]);

        $start = Carbon::parse($data['start_date']);
        $end   = Carbon::parse($data['end_date']);

        // H-7 hanya utk annual (sesuai brief)
        if ($data['type'] === 'CT') {
            abort_if($start->lt(now()->startOfDay()->addDays(7)), 422, 'Cuti tahunan minimal H-7.');
        }

        // Hitung hari kerja
        $days = $workday->countWorkingDays($emp, $start, $end);

        $leave = $emp->leaveRequests()->create([
            'type'       => $data['type'],
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
            'days'       => $days,
            'reason'     => $data['reason'] ?? null,
            'status'     => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return redirect()->route('leaves.show', $leave)->with('ok', "Pengajuan tersimpan. Lama cuti: {$days} hari kerja. Menunggu Persetujuan");
    }

    /**
     * Display the specified resource.
     */
    public function show(LeaveRequest $leaf)
    {
        $this->ensureAdmin();
        // route-model binding param 'leaf' → resource 'leaves' (Laravel singularization)
        $leaf->load('employee', 'approver');
        $user = Auth::user();
        if (in_array($user->role, ['employee'])) {
            abort_unless(optional($user->employee)->id === $leaf->employee_id, 403);
        }
        return view('leaves.show', ['lr' => $leaf]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LeaveRequest $leaf)
    {
        $this->ensureAdmin();
        $user = Auth::user();
        abort_unless($leaf->status === 'pending', 403);
        if (in_array($user->role, ['employee'])) {
            abort_unless(optional($user->employee)->id === $leaf->employee_id, 403);
        }
        return view('leaves.edit', ['lr' => $leaf]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LeaveRequestRequest $request, LeaveRequest $leaf, WorkdayService $workday)
    {
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 403, 'Hanya karyawan.');

        // pastikan pengajuan ini milik karyawan bersangkutan
        abort_if($leaf->employee_id !== $emp->id, 404);

        $data = $request->validate([
            'type'       => ['required', 'in:CT,CK'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'reason'     => ['nullable', 'string', 'max:500'],
        ]);

        $start = Carbon::parse($data['start_date']);
        $end   = Carbon::parse($data['end_date']);

        if ($data['type'] === 'CT') {
            abort_if($start->lt(now()->startOfDay()->addDays(7)), 422, 'Cuti tahunan minimal H-7.');
        }

        $days = $workday->countWorkingDays($emp, $start, $end);

        $leaf->update([
            'type'       => $data['type'],
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
            'days'       => $days,
            'reason'     => $data['reason'] ?? null,
        ]);

        return redirect()
            ->route('leaves.show', $leaf)
            ->with('ok', "Pengajuan diperbarui. Lama cuti: {$days} hari kerja.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LeaveRequest $leaf)
    {
        $this->ensureAdmin();
        abort_unless($leaf->status === 'pending', 403);
        if ($leaf->attachment_path) Storage::disk('public')->delete($leaf->attachment_path);
        $leaf->delete();
        return redirect()->route('leaves.index')->with('ok', 'Pengajuan cuti dibatalkan.');
    }

    // ===== Actions: approve / reject (HR/Admin saja) =====
    public function approve(LeaveRequest $leaf)
    {
        $this->ensureAdmin();
        $user = Auth::user();
        abort_unless(in_array($user->role, ['admin', 'hr']), 403);
        abort_unless($leaf->status === 'pending', 422, 'Sudah diproses.');
        $this->svc->approve($leaf, Auth::id());
        return back()->with('ok', 'Cuti disetujui & kehadiran dibuat.');
    }

    public function reject(LeaveRequest $leaf)
    {
        $this->ensureAdmin();
        $user = Auth::user();
        abort_unless(in_array($user->role, ['admin', 'hr']), 403);
        abort_unless($leaf->status === 'pending', 422);
        $this->svc->reject($leaf, Auth::id());
        return back()->with('ok', 'Cuti ditolak.');
    }
}
