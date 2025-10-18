<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PresenceTapRequest;
use App\Http\Resources\PresenceResource;
use App\Models\Location;
use App\Models\Presence;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\GeoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PresenceApiController extends Controller
{
    public function __construct(
        private GeoService $geo,
        private AttendanceService $svc
    ) {
        // semua endpoint di-routes sudah berada di group auth:sanctum
        // jadi tidak perlu ulang middleware di sini
    }

    /**
     * Status presensi hari ini + label tombol (Check-in/Check-out)
     */
    public function today(Request $request)
    {
        $user = $request->user();

        // jaga-jaga jika guard mengembalikan GenericUser
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }

        $emp = $user?->employee;
        abort_unless($emp, 403, 'Hanya karyawan yang dapat presensi.');

        $presence = Presence::with(['inLocation', 'outLocation', 'status'])
            ->firstOrNew(['employee_id' => $emp->id, 'date' => today()]);

        $label = $this->svc->isCheckInWindow(now()) ? 'Check-in' : 'Check-out';

        return new PresenceResource($presence, $label);
    }

    /**
     * Daftar lokasi yang diizinkan (default + multi-lokasi)
     */
    public function allowedLocations(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $allowed = collect([$emp->defaultLocation])
            ->merge($emp->allowedLocations ?? [])
            ->filter()
            ->values()
            ->map(fn(Location $l) => [
                'id'    => $l->id,
                'code'  => $l->code,
                'name'  => $l->name,
                'lat'   => (float) $l->lat,
                'lng'   => (float) $l->lng,
                'radius' => (int) $l->radius_meters,
            ]);

        return response()->json(['data' => $allowed]);
    }

    /**
     * Satu tombol untuk Check-in / Check-out (server yang menentukan)
     * - Validasi radius geo
     * - Simpan foto (public disk) dan koordinat
     * - Hitung ulang status presensi
     */
    public function tap(PresenceTapRequest $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403, 'Hanya karyawan yang dapat presensi.');

        // Validasi geo: harus dalam salah satu lokasi yang diizinkan
        $lat = (float) $request->lat;
        $lng = (float) $request->lng;

        $loc = $this->geo->resolveAllowedLocation($emp, $lat, $lng);
        abort_if(! $loc, 422, 'Anda berada di luar radius lokasi.');

        $presence = Presence::firstOrCreate([
            'employee_id' => $emp->id,
            'date'        => today(),
        ]);

        // simpan foto ke disk public
        $disk = 'public';
        $dir  = 'presences/' . today()->format('Y/m/d');
        $path = $request->file('photo')->store($dir, $disk);

        if ($this->svc->isCheckInWindow(now())) {
            // CHECK-IN
            abort_if($presence->check_in_at, 422, 'Sudah check-in hari ini.');

            $presence->fill([
                'check_in_at'         => now(),
                'check_in_lat'        => $lat,
                'check_in_lng'        => $lng,
                'check_in_location_id' => $loc->id,
                'check_in_photo'      => $path,
            ])->save();
        } else {
            // CHECK-OUT
            abort_if($presence->check_out_at, 422, 'Sudah check-out hari ini.');

            $presence->fill([
                'check_out_at'         => now(),
                'check_out_lat'        => $lat,
                'check_out_lng'        => $lng,
                'check_out_location_id' => $loc->id,
                'check_out_photo'      => $path,
            ])->save();
        }

        // Hitung status sesuai aturan (IN/TCK/TCM/DT/PA/MK)
        $this->svc->recomputeStatus($presence);

        // kembalikan resource terbaru
        $presence->load(['inLocation', 'outLocation', 'status']);
        return new PresenceResource($presence);
    }

    /**
     * Riwayat presensi karyawan (paginate)
     * Querystring: ?from=YYYY-MM-DD&to=YYYY-MM-DD&status=IN|DT|...&page=1
     */
    public function history(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            $user = User::find($user->getAuthIdentifier());
        }
        $emp = $user?->employee;
        abort_unless($emp, 403);

        $q = Presence::where('employee_id', $emp->id)
            ->orderByDesc('date');

        if ($request->filled('from')) {
            $q->whereDate('date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('date', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $q->where('status_code', $request->string('status'));
        }

        $list = $q->with(['inLocation', 'outLocation'])->paginate(20);

        return PresenceResource::collection($list);
    }
}
