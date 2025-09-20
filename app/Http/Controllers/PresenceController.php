<?php

namespace App\Http\Controllers;

use App\Http\Requests\PresenceTapRequest;
use App\Models\Presence;
use App\Models\Location;
use App\Services\GeoService;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresenceController extends Controller
{
    public function __construct(
        private GeoService $geo,
        private AttendanceService $svc
    ) {
        $this->middleware('auth');
    }

    // private function ensureHrOrAdmin()
    // {
    //     $u = Auth::user();
    //     abort_unless($u && in_array($u->role, ['admin', 'hr', 'employee']), 403);
    // }

    // Halaman utama presensi hari ini
    public function today(Request $request)
    {
        //$this->ensureHrOrAdmin();
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 403, 'Hanya karyawan yang dapat presensi.');

        $now = now();
        $label = $this->svc->isCheckInWindow($now) ? 'Check-in' : 'Check-out';

        $presence = Presence::with(['inLocation', 'outLocation', 'status'])
            ->firstOrNew(['employee_id' => $emp->id, 'date' => today()]);

        // lokasi yang diizinkan (default + multi-lokasi) → untuk peta
        $allowed = collect([$emp->defaultLocation])->merge($emp->allowedLocations ?? [])
            ->filter()->values()->map(fn(Location $l) => [
                'id' => $l->id,
                'code' => $l->code,
                'name' => $l->name,
                'lat' => (float)$l->lat,
                'lng' => (float)$l->lng,
                'r' => (int)$l->radius_meters
            ])->all();

        return view('presence.today', compact('presence', 'label', 'allowed'));
    }

    // 1 tombol untuk CI/CO; server yang tentukan aksi
    public function tap(PresenceTapRequest $request)
    {
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 403, 'Hanya karyawan yang dapat presensi.');

        // Validasi geo: harus dalam salah satu lokasi diizinkan
        $loc = $this->geo->resolveAllowedLocation($emp, (float)$request->lat, (float)$request->lng);
        abort_if(!$loc, 422, 'Anda di luar radius lokasi.');

        $presence = Presence::firstOrCreate(['employee_id' => $emp->id, 'date' => today()]);

        if ($this->svc->isCheckInWindow(now())) {
            // CHECK-IN
            abort_if($presence->check_in_at, 422, 'Sudah check-in hari ini.');
            $presence->check_in_at = now();
            $presence->check_in_lat = $request->lat;
            $presence->check_in_lng = $request->lng;
            $presence->check_in_location_id = $loc->id;
            $presence->check_in_photo = $this->storePhoto($request, 'in');
            $presence->save();
        } else {
            // CHECK-OUT
            abort_if($presence->check_out_at, 422, 'Sudah check-out hari ini.');
            $presence->check_out_at = now();
            $presence->check_out_lat = $request->lat;
            $presence->check_out_lng = $request->lng;
            $presence->check_out_location_id = $loc->id;
            $presence->check_out_photo = $this->storePhoto($request, 'out');
            $presence->save();
        }

        // Hitung status sesuai aturan
        $this->svc->recomputeStatus($presence);

        return back()->with('ok', 'Presensi terekam.');
    }

    private function storePhoto(PresenceTapRequest $request, string $type): string
    {
        $path = "presences/" . today()->format('Y/m/d');
        $ext  = $request->file('photo')->getClientOriginalExtension();
        $name = Auth::id() . "_{$type}_" . now()->format('His') . "." . $ext;
        return $request->file('photo')->storeAs($path, $name, 'public'); // requires storage:link
    }
}
