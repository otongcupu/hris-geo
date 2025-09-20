<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Models\City;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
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
        $locations = Location::with('city')
            ->when($q, function ($qq) use ($q) {
                $qq->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhereHas('city', fn($c) => $c->where('name', 'like', "%{$q}%")
                        ->orWhere('province', 'like', "%{$q}%"));
            })
            ->orderBy('code')
            ->paginate(10)->withQueryString();

        return view('locations.index', compact('locations', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        $location = new Location();
        $cities = City::orderBy('province')->orderBy('name')->get();
        return view('locations.create', compact('location', 'cities'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LocationRequest $request)
    {
        $this->ensureAdmin();
        Location::create($request->validated());
        return redirect()->route('locations.index')->with('ok', 'Location berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show()
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Location $location)
    {
        $this->ensureAdmin();
        $cities = City::orderBy('province')->orderBy('name')->get();
        return view('locations.edit', compact('location', 'cities'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LocationRequest $request, Location $location)
    {
        $this->ensureAdmin();
        $location->update($request->validated());
        return redirect()->route('locations.index')->with('ok', 'Location berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Location $location)
    {
        $this->ensureAdmin();
        try {
            $location->delete();
            return redirect()->route('locations.index')->with('ok', 'Location berhasil dihapus.');
        } catch (QueryException $e) {
            // Kemungkinan terpakai sebagai FK (employee default_location / presence)
            return redirect()->route('locations.index')->with('error', 'Tidak bisa dihapus karena sedang digunakan.');
        }
    }
}
