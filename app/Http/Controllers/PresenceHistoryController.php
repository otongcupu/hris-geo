<?php

namespace App\Http\Controllers;

use App\Models\Presence;
use App\Models\PresenceCode;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresenceHistoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function ensureHrOrAdmin()
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr', 'employee']), 403);
    }

    public function index(Request $request)
    {
        $this->ensureHrOrAdmin();
        $user = Auth::user();
        $isAdminOrHr = in_array($user->role, ['admin', 'hr']);

        // default filter: 30 hari terakhir
        $defaultFrom = now()->subDays(30)->toDateString();
        $defaultTo   = now()->toDateString();

        $dateFrom = $request->get('date_from', $defaultFrom);
        $dateTo   = $request->get('date_to', $defaultTo);
        $status   = $request->get('status');     // kode: IN/DT/PA/...
        $q        = trim($request->get('q', '')); // cari nama/NIK
        $empId    = $isAdminOrHr ? $request->get('employee_id') : optional($user->employee)->id;
        $locId    = $request->get('location_id'); // filter lokasi (in/out)

        $query = Presence::with(['employee', 'status', 'inLocation', 'outLocation'])
            ->when($dateFrom, fn($qq) => $qq->whereDate('date', '>=', $dateFrom))
            ->when($dateTo,   fn($qq) => $qq->whereDate('date', '<=', $dateTo))
            ->when($empId,    fn($qq) => $qq->where('employee_id', $empId))
            ->when($status,   fn($qq) => $qq->whereHas('status', fn($s) => $s->where('code', $status)))
            ->when($locId,    fn($qq) => $qq->where(fn($w) => $w
                ->where('check_in_location_id', $locId)
                ->orWhere('check_out_location_id', $locId)))
            ->when($q && $isAdminOrHr, fn($qq) => $qq->whereHas('employee', function ($e) use ($q) {
                $e->where('full_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
            }))
            ->orderBy('date', 'desc')
            ->orderBy('employee_id');

        $presences = $query->paginate(15)->withQueryString();

        // data dropdown
        $statuses  = PresenceCode::orderBy('code')->get(['id', 'code', 'label', 'badge_color']);
        $employees = $isAdminOrHr ? Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']) : collect();
        $locations = $isAdminOrHr ? Location::orderBy('code')->get(['id', 'code', 'name']) : collect();

        return view('presences.index', compact(
            'presences',
            'statuses',
            'employees',
            'locations',
            'isAdminOrHr',
            'dateFrom',
            'dateTo',
            'status',
            'q',
            'empId',
            'locId'
        ));
    }

    public function show(Presence $presence)
    {
        $this->ensureHrOrAdmin();
        $presence->load(['employee', 'status', 'inLocation', 'outLocation']);
        $user = Auth::user();

        // authorization: employee hanya boleh lihat miliknya
        if (in_array($user->role, ['employee'])) {
            abort_unless(optional($user->employee)->id === $presence->employee_id, 403);
        }

        return view('presences.show', compact('presence'));
    }
}
