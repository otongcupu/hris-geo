<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusinessTripRequest;
use App\Models\{BusinessTrip, BusinessTripRate, Employee};
use App\Services\BusinessTripService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BusinessTripController extends Controller
{
    public function __construct(private BusinessTripService $svc)
    {
        $this->middleware(['auth']);
    }

    // ===== Helpers RBAC =====
    private function ensureHrOrAdmin(): void
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr']), 403);
    }

    private function currentEmployeeId(): ?int
    {
        return optional(Auth::user())->employee?->id;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $u = Auth::user();
        $isHrAdm = $u && in_array($u->role, ['admin', 'hr']);

        $q       = trim($request->get('q', ''));
        $status  = $request->get('status');
        $empId   = $isHrAdm ? $request->get('employee_id') : $this->currentEmployeeId();

        $items = BusinessTrip::with(['employee', 'rate', 'approver'])
            ->when(!$isHrAdm, fn($qq) => $qq->where('employee_id', $empId))
            ->when($empId,   fn($qq) => $qq->where('employee_id', $empId))
            ->when($status,  fn($qq) => $qq->where('status', $status))
            ->when($q && $isHrAdm, fn($qq) => $qq->whereHas('employee', function ($e) use ($q) {
                $e->where('full_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
            }))
            ->orderByDesc('id')->paginate(12)->withQueryString();

        $employees = $isHrAdm ? Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']) : collect();
        $rates = BusinessTripRate::where('is_active', true)->orderBy('name')->get();

        return view('trips.index', compact('items', 'employees', 'rates', 'isHrAdm', 'q', 'status', 'empId'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $empId = $this->currentEmployeeId();
        abort_unless($empId, 403, 'Hanya karyawan yang dapat mengajukan trip.');
        $rates = BusinessTripRate::where('is_active', true)->orderBy('name')->get();
        return view('trips.create', compact('rates'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BusinessTripRequest $request)
    {
        $u = Auth::user();
        $isHrAdm = in_array($u->role, ['admin', 'hr']);

        $empId = $isHrAdm ? ($request->employee_id ?? $this->currentEmployeeId()) : $this->currentEmployeeId();
        abort_unless($empId, 403);

        $bt = new BusinessTrip($request->only([
            'rate_id',
            'start_date',
            'end_date',
            'destination',
            'purpose',
            'use_office_vehicle',
            'hotel_nights',
            'hotel_amount'
        ]));
        $bt->employee_id = $empId;
        $bt->created_by  = $u->id;

        if ($request->hasFile('attachment')) {
            $bt->attachment_path = $request->file('attachment')->store('trips', 'public');
        }

        // Hitung estimasi awal (final akan dihitung saat approve)
        $this->svc->compute($bt);
        $bt->save();

        return redirect()->route('trips.index')->with('ok', 'Pengajuan perjalanan dinas dibuat (pending).');
    }

    /**
     * Display the specified resource.
     */
    public function show(BusinessTrip $trip)
    {
        $u = Auth::user();
        $isHrAdm = $u && in_array($u->role, ['admin', 'hr']);
        if (!$isHrAdm) {
            abort_unless($trip->employee_id === $this->currentEmployeeId(), 403);
        }
        $trip->load(['employee', 'rate', 'approver', 'creator']);
        return view('trips.show', compact('trip', 'isHrAdm'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BusinessTrip $trip)
    {
        $u = Auth::user();
        $isHrAdm = in_array($u->role, ['admin', 'hr']);
        // hanya boleh edit saat pending; employee boleh edit miliknya
        abort_unless($trip->status === 'pending', 403);
        if (!$isHrAdm) abort_unless($trip->employee_id === $this->currentEmployeeId(), 403);

        $rates = BusinessTripRate::where('is_active', true)->orderBy('name')->get();
        return view('trips.edit', compact('trip', 'rates'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BusinessTripRequest $request, BusinessTrip $trip)
    {
        abort_unless($trip->status === 'pending', 403);
        $u = Auth::user();
        $isHrAdm = in_array($u->role, ['admin', 'hr']);
        if (!$isHrAdm) abort_unless($trip->employee_id === $this->currentEmployeeId(), 403);

        $trip->fill($request->only([
            'rate_id',
            'start_date',
            'end_date',
            'destination',
            'purpose',
            'use_office_vehicle',
            'hotel_nights',
            'hotel_amount'
        ]));

        if ($request->hasFile('attachment')) {
            if ($trip->attachment_path) Storage::disk('public')->delete($trip->attachment_path);
            $trip->attachment_path = $request->file('attachment')->store('trips', 'public');
        }

        $this->svc->compute($trip);
        $trip->save();

        return redirect()->route('trips.index')->with('ok', 'Pengajuan diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BusinessTrip $trip)
    {
        abort_unless($trip->status === 'pending', 403);
        $u = Auth::user();
        $isHrAdm = in_array($u->role, ['admin', 'hr']);
        if (!$isHrAdm) abort_unless($trip->employee_id === $this->currentEmployeeId(), 403);

        if ($trip->attachment_path) Storage::disk('public')->delete($trip->attachment_path);
        $trip->delete();
        return redirect()->route('trips.index')->with('ok', 'Pengajuan dihapus.');
    }

    // ===== Actions: Approve / Reject (HR/Admin) =====
    public function approve(BusinessTrip $trip)
    {
        $this->ensureHrOrAdmin();
        abort_unless($trip->status === 'pending', 422, 'Sudah diproses.');
        $this->svc->approve($trip, Auth::id());
        return back()->with('ok', 'Trip disetujui & presensi DLK dibuat.');
    }

    public function reject(BusinessTrip $trip)
    {
        $this->ensureHrOrAdmin();
        abort_unless($trip->status === 'pending', 422);
        $this->svc->reject($trip, Auth::id());
        return back()->with('ok', 'Trip ditolak.');
    }
}
