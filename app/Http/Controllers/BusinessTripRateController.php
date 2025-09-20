<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusinessTripRateRequest;
use App\Models\BusinessTripRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BusinessTripRateController extends Controller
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
        $items = BusinessTripRate::when($q, fn($qq) => $qq->where('name', 'like', "%{$q}%"))
            ->orderBy('name')->paginate(12)->withQueryString();
        return view('trip_rates.index', compact('items', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        return view('trip_rates.create', ['rate' => new BusinessTripRate()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BusinessTripRateRequest $request)
    {
        $this->ensureAdmin();
        BusinessTripRate::create($request->validated());
        return redirect()->route('trip-rates.index')->with('ok', 'Tarif dibuat.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BusinessTripRate $business_trip_rate)
    {
        $this->ensureAdmin();
        return view('trip_rates.edit', ['rate' => $business_trip_rate]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BusinessTripRateRequest $request, BusinessTripRate $business_trip_rate)
    {
        $this->ensureAdmin();
        $business_trip_rate->update($request->validated());
        return redirect()->route('trip-rates.index')->with('ok', 'Tarif diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BusinessTripRate $business_trip_rate)
    {
        $this->ensureAdmin();
        $business_trip_rate->delete();
        return redirect()->route('trip-rates.index')->with('ok', 'Tarif dihapus.');
    }
}
