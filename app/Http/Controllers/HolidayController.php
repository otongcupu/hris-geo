<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\HolidayRequest;
use App\Models\Holiday;
use Illuminate\Support\Facades\Auth;

class HolidayController extends Controller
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
        $q     = trim($request->get('q', ''));      // cari nama / yyyy-mm / yyyy
        $type  = $request->get('type');            // HB / OF / null
        $year  = $request->get('year');            // filter tahun

        $items = Holiday::when($q, function ($qq) use ($q) {
            $qq->where('name', 'like', "%{$q}%")
                ->orWhere('date', 'like', "%{$q}%"); // bisa "2025-12"
        })
            ->when($type, fn($qq) => $qq->where('type', $type))
            ->when($year, fn($qq) => $qq->whereYear('date', $year))
            ->orderBy('date', 'asc')
            ->paginate(12)->withQueryString();

        // tahun untuk dropdown filter (ambil dari data yang ada)
        $years = Holiday::selectRaw('YEAR(date) y')->distinct()->orderBy('y', 'desc')->pluck('y');

        return view('holidays.index', compact('items', 'q', 'type', 'year', 'years'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        $holiday = new Holiday();
        return view('holidays.create', compact('holiday'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(HolidayRequest $request)
    {
        $this->ensureAdmin();
        Holiday::create($request->validated());
        return redirect()->route('holidays.index')->with('ok', 'Holiday berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Holiday $holiday)
    {
        $this->ensureAdmin();
        return view('holidays.edit', compact('holiday'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(HolidayRequest $request, Holiday $holiday)
    {
        $this->ensureAdmin();
        $holiday->update($request->validated());
        return redirect()->route('holidays.index')->with('ok', 'Holiday berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Holiday $holiday)
    {
        $this->ensureAdmin();
        $holiday->delete();
        return redirect()->route('holidays.index')->with('ok', 'Holiday berhasil dihapus.');
    }
}
