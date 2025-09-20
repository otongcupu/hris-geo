<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\WorkShiftRequest;
use App\Models\WorkShift;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class WorkShiftController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function ensureHrOrAdmin()
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin']), 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureHrOrAdmin();
        $q = trim($request->get('q', ''));
        $items = WorkShift::when($q, function ($qq) use ($q) {
            $qq->where('name', 'like', "%{$q}%")
                ->orWhere('start_time', 'like', "%{$q}%")
                ->orWhere('end_time', 'like', "%{$q}%");
        })
            ->orderBy('start_time')
            ->paginate(10)->withQueryString();

        return view('work_shifts.index', compact('items', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureHrOrAdmin();
        $ws = new WorkShift();
        return view('work_shifts.create', compact('ws'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WorkShiftRequest $request)
    {
        $this->ensureHrOrAdmin();
        WorkShift::create($request->validated());
        return redirect()->route('work-shifts.index')->with('ok', 'Work shift berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(WorkShift $work_shift)
    {
        $this->ensureHrOrAdmin();
        $ws = $work_shift;
        return view('work_shifts.edit', compact('ws'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(WorkShiftRequest $request, WorkShift $work_shift)
    {
        $this->ensureHrOrAdmin();
        $work_shift->update($request->validated());
        return redirect()->route('work-shifts.index')->with('ok', 'Work shift berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WorkShift $work_shift)
    {
        $this->ensureHrOrAdmin();
        try {
            $work_shift->delete();
            return redirect()->route('work-shifts.index')->with('ok', 'Work shift berhasil dihapus.');
        } catch (QueryException $e) {
            // kemungkinan sedang menjadi FK di employees / rules lain
            return redirect()->route('work-shifts.index')->with('error', 'Tidak bisa dihapus karena sedang digunakan.');
        }
    }
}
