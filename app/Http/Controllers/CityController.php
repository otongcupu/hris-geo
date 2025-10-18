<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\CityRequest;
use App\Models\City;
use Illuminate\Support\Facades\Auth;

class CityController extends Controller
{
    public function __construct()
    {
        // Pastikan base Controller extend Illuminate\Routing\Controller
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
        $cities = City::when($q, function ($qq) use ($q) {
            $qq->where('name', 'like', "%{$q}%")
                ->orWhere('province', 'like', "%{$q}%");
        })
            ->orderBy('province')->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('cities.index', compact('cities', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        $city = new City();
        return view('cities.create', compact('city'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CityRequest $request)
    {
        $this->ensureAdmin();
        City::create($request->validated());
        return redirect()->route('cities.index')->with('ok', 'City berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(City $city)
    {
        $this->ensureAdmin();
        return view('cities.edit', compact('city'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CityRequest $request, City $city)
    {
        $this->ensureAdmin();
        $city->update($request->validated());
        return redirect()->route('cities.index')->with('ok', 'City berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(City $city)
    {
        $this->ensureAdmin();
        $city->delete();
        return redirect()->route('cities.index')->with('ok', 'City berhasil dihapus.');
    }
}
