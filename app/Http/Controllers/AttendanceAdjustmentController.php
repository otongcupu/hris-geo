<?php

namespace App\Http\Controllers;

use App\Models\{AttendanceAdjustment, Employee};
use App\Services\AttendanceAdjustmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AttendanceAdjustmentController extends Controller
{
    public function __construct(private AttendanceAdjustmentService $svc)
    {
        $this->middleware(['auth']); // role cek manual
    }

    private function ensureHrOrAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['admin', 'hr']), 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureHrOrAdmin();

        $q = trim($request->get('q', ''));
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        $items = AttendanceAdjustment::with(['employee', 'creator'])
            ->when($q, fn($qq) => $qq->whereHas('employee', function ($e) use ($q) {
                $e->where('full_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
            }))
            ->when($dateFrom, fn($qq) => $qq->whereDate('start_date', '>=', $dateFrom))
            ->when($dateTo,   fn($qq) => $qq->whereDate('end_date', '<=', $dateTo))
            ->orderByDesc('id')
            ->paginate(12)->withQueryString();

        $employees = Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']);

        return view('adjustments.index', compact('items', 'employees', 'q', 'dateFrom', 'dateTo'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureHrOrAdmin();
        $employees = Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']);
        return view('adjustments.create', compact('employees'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->ensureHrOrAdmin();

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'type'        => ['required', 'in:SD,CT,CTD'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'reason'      => ['nullable', 'string', 'max:255'],
            'attachment'  => ['nullable', 'file', 'max:4096'],
        ]);

        $adj = new \App\Models\AttendanceAdjustment($data);
        $adj->created_by = Auth::id();

        if ($request->hasFile('attachment')) {
            $adj->attachment_path = $request->file('attachment')->store('adjustments', 'public');
        }

        $adj->save();

        // Terapkan ke presences
        $this->svc->apply($adj);

        return redirect()->route('adjustments.index')->with('ok', 'Adjustment diterapkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(AttendanceAdjustment $adjustment)
    {
        $this->ensureHrOrAdmin();
        $adjustment->load(['employee', 'creator']);
        return view('adjustments.show', compact('adjustment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        abort(404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        abort(404);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AttendanceAdjustment $adjustment)
    {
        $this->ensureHrOrAdmin();

        // Catatan: menghapus adjustment TIDAK otomatis rollback presences (sengaja demi audit).
        if ($adjustment->attachment_path) {
            Storage::disk('public')->delete($adjustment->attachment_path);
        }
        $adjustment->delete();

        return redirect()->route('adjustments.index')->with('ok', 'Adjustment dihapus (presensi tidak diubah balik).');
    }
}
