<?php

namespace App\Http\Controllers;

use App\Http\Requests\DivisionRequest;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DivisionController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    private function ensureAdmin(): void
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin']), 403);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();
        $q = trim($request->get('q', ''));
        $divisions = Division::when($q, fn($qq) => $qq->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('divisions.index', compact('divisions', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        $division = new Division();
        return view('divisions.create', compact('division'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DivisionRequest $request)
    {
        $this->ensureAdmin();
        Division::create($request->validated());
        return redirect()->route('divisions.index')->with('ok', 'Division berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Division $division)
    {
        $this->ensureAdmin();
        return view('divisions.edit', compact('division'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DivisionRequest $request, Division $division)
    {
        $this->ensureAdmin();
        $division->update($request->validated());
        return redirect()->route('divisions.index')->with('ok', 'Division berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Division $division)
    {
        $division->delete();
        return redirect()->route('divisions.index')->with('ok', 'Division berhasil dihapus.');
    }
}
