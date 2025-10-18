<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\WorkGroupRequest;
use App\Models\WorkGroup;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class WorkGroupController extends Controller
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
        $items = WorkGroup::when($q, fn($qq) => $qq->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('work_groups.index', compact('items', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureHrOrAdmin();
        $wg = new WorkGroup();
        $selectedDays = []; // default kosong
        return view('work_groups.create', compact('wg', 'selectedDays'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WorkGroupRequest $request)
    {
        $this->ensureHrOrAdmin();
        WorkGroup::create($request->only('name', 'work_days_mask'));
        return redirect()->route('work-groups.index')->with('ok', 'Work group berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(WorkGroup $work_group)
    {
        $this->ensureHrOrAdmin();
        $wg = $work_group;
        $selectedDays = WorkGroup::decodeDays((int) $wg->work_days_mask);
        return view('work_groups.edit', compact('wg', 'selectedDays'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(WorkGroupRequest $request, WorkGroup $work_group)
    {
        $this->ensureHrOrAdmin();
        $work_group->update($request->only('name', 'work_days_mask'));
        return redirect()->route('work-groups.index')->with('ok', 'Work group berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WorkGroup $work_group)
    {
        $this->ensureHrOrAdmin();
        try {
            $work_group->delete();
            return redirect()->route('work-groups.index')->with('ok', 'Work group berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()->route('work-groups.index')
                ->with('error', 'Tidak bisa dihapus karena sedang digunakan.');
        }
    }
}
