<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PresenceCode;
use Illuminate\Support\Facades\Auth;

class PresenceCodeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function ensureHrOrAdmin()
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr']), 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureHrOrAdmin();
        $q = trim($request->get('q', ''));
        $items = PresenceCode::when($q, function ($qq) use ($q) {
            $qq->where('code', 'like', "%{$q}%")
                ->orWhere('label', 'like', "%{$q}%");
        })
            ->orderBy('code')
            ->paginate(20)->withQueryString();

        return view('presence_codes.index', compact('items', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        abort(404);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort(404);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        abort(404);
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
    public function destroy(string $id)
    {
        abort(404);
    }
}
