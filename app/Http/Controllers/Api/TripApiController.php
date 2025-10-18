<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessTrip;
use App\Models\BusinessTripRate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TripApiController extends Controller
{
    /**
     * GET /api/v1/trip-rates
     * Daftar master tarif perjalanan dinas.
     */
    public function rates(Request $request)
    {
        $rates = BusinessTripRate::query()
            ->orderBy('name')
            ->get(['id', 'name', 'daily_pocket', 'daily_meal', 'daily_transport', 'hotel_rate']);

        // fallback jika skema kolom berbeda
        if ($rates->isEmpty() && BusinessTripRate::query()->exists()) {
            $rates = BusinessTripRate::query()->get();
        }

        return response()->json([
            'data' => $rates->map(fn($r) => [
                'id'               => $r->id,
                'name'             => $r->name ?? ($r->code ?? 'Rate'),
                'daily_pocket'     => (float)($r->daily_pocket     ?? $r->pocket         ?? $r->pocket_amount     ?? 0),
                'daily_meal'       => (float)($r->daily_meal       ?? $r->meal           ?? $r->meal_amount       ?? 0),
                'daily_transport'  => (float)($r->daily_transport  ?? $r->transport      ?? $r->transport_amount  ?? 0),
                'hotel_rate'       => (float)($r->hotel_rate       ?? $r->hotel          ?? 0),
            ])
        ]);
    }

    /**
     * GET /api/v1/trips
     * List perjalanan dinas milik karyawan (paginate).
     * QS: ?from=YYYY-MM-DD&to=YYYY-MM-DD&status=pending|approved|rejected&page=1
     */
    public function index(Request $request)
    {
        $user = $this->authUser($request);
        $emp  = $user?->employee;
        abort_unless($emp, 403);

        $q = BusinessTrip::where('employee_id', $emp->id)
            ->orderByDesc('start_date');

        if ($request->filled('from')) {
            $q->whereDate('start_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('end_date', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }

        $list = $q->paginate(20);

        return response()->json([
            'data' => $list->items(),
            'meta' => [
                'current_page' => $list->currentPage(),
                'per_page'     => $list->perPage(),
                'total'        => $list->total(),
            ],
        ]);
    }

    /**
     * POST /api/v1/trips
     * Ajukan perjalanan dinas (hitung komponen).
     *
     * Body (multipart/form-data atau JSON tanpa attachment):
     * - rate_id (required)
     * - start_date (Y-m-d, required)
     * - end_date   (Y-m-d, required, >= start_date)
     * - destination (string, required)
     * - purpose (string, optional)
     * - use_office_vehicle (bool, optional)
     * - hotel_nights (int, optional)
     * - hotel_amount (decimal, optional; aktual nota)
     * - attachment (file, optional)
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'rate_id'            => ['required', Rule::exists('business_trip_rates', 'id')],
            'start_date'         => ['required', 'date'],
            'end_date'           => ['required', 'date', 'after_or_equal:start_date'],
            'destination'        => ['required', 'string', 'max:120'],
            'purpose'            => ['nullable', 'string', 'max:200'],
            'use_office_vehicle' => ['sometimes', 'boolean'],
            'hotel_nights'       => ['sometimes', 'nullable', 'integer', 'min:0'],
            'hotel_amount'       => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'attachment'         => ['sometimes', 'file', 'max:4096'], // pdf/jpg/png dsb (atur mimes jika perlu)
        ]);

        $user = $this->authUser($request);
        $emp  = $user?->employee;
        abort_unless($emp, 403, 'Hanya karyawan.');

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end   = Carbon::parse($data['end_date'])->startOfDay();
        $days  = $start->diffInDays($end) + 1; // inklusif

        // ambil rate & normalisasi nilai
        $rate = BusinessTripRate::findOrFail($data['rate_id']);
        [$pocketRate, $mealRate, $transportRate, $hotelRate] = $this->readRate($rate);

        $useOfficeVehicle = (bool)($data['use_office_vehicle'] ?? false);

        // perhitungan
        $amountPocket    = round($days * $pocketRate, 2);
        $amountMeal      = round($days * $mealRate, 2);
        $amountTransport = $useOfficeVehicle ? 0.0 : round($days * $transportRate, 2);

        $hotelNights  = (int)($data['hotel_nights'] ?? 0);
        $hotelAmount  = (float)($data['hotel_amount'] ?? 0);
        // jika hotel_amount kosong tapi ada rate hotel, estimasi dari rate:
        $amountHotel  = $hotelAmount > 0 ? $hotelAmount : round($hotelNights * $hotelRate, 2);

        $amountTotal  = round($amountPocket + $amountMeal + $amountTransport + $amountHotel, 2);

        // simpan lampiran (opsional)
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('trips/' . now()->format('Y/m'), 'public');
        }

        $trip = BusinessTrip::create([
            'employee_id'         => $emp->id,
            'rate_id'             => $rate->id,
            'start_date'          => $start->toDateString(),
            'end_date'            => $end->toDateString(),
            'destination'         => $data['destination'],
            'purpose'             => $data['purpose'] ?? null,
            'use_office_vehicle'  => $useOfficeVehicle,
            'hotel_nights'        => $hotelNights,
            'hotel_amount'        => $hotelAmount,
            'days'                => $days,
            'amount_pocket'       => $amountPocket,
            'amount_meal'         => $amountMeal,
            'amount_transport'    => $amountTransport,
            'amount_hotel'        => $amountHotel,
            'amount_total'        => $amountTotal,
            'status'              => 'pending',
            'approver_id'         => null,
            'approved_at'         => null,
            'attachment_path'     => $attachmentPath,
            'created_by'          => $user->id,
        ]);

        return response()->json([
            'message' => 'Pengajuan perjalanan dinas dibuat.',
            'data'    => $trip,
        ], 201);
    }

    /**
     * PUT /api/v1/trips/{id}/approve (HR/Admin)
     */
    public function approve(Request $request, int $id)
    {
        $user = $this->authUser($request);
        abort_unless($user && in_array($user->role, ['admin', 'hr']), 403);

        $trip = BusinessTrip::findOrFail($id);
        abort_if($trip->status !== 'pending', 422, 'Hanya pengajuan pending yang bisa di-approve.');

        $trip->status      = 'approved';
        $trip->approver_id = $user->id;
        $trip->approved_at = now();
        $trip->save();

        return response()->json(['message' => 'Perjalanan dinas disetujui.', 'data' => $trip]);
    }

    /**
     * PUT /api/v1/trips/{id}/reject (HR/Admin)
     */
    public function reject(Request $request, int $id)
    {
        $user = $this->authUser($request);
        abort_unless($user && in_array($user->role, ['admin', 'hr']), 403);

        $trip = BusinessTrip::findOrFail($id);
        abort_if($trip->status !== 'pending', 422, 'Hanya pengajuan pending yang bisa di-reject.');

        $trip->status      = 'rejected';
        $trip->approver_id = $user->id;
        $trip->approved_at = now();
        $trip->save();

        return response()->json(['message' => 'Perjalanan dinas ditolak.', 'data' => $trip]);
    }

    // ============================================================
    // Helpers
    // ============================================================

    private function authUser(Request $request): ?User
    {
        $u = $request->user();
        if ($u instanceof User) return $u;
        return $u ? User::find($u->getAuthIdentifier()) : null;
    }

    /**
     * Normalisasi struktur rate agar tahan perbedaan skema kolom.
     * Kembalikan [pocket, meal, transport, hotelRate]
     */
    private function readRate(BusinessTripRate $r): array
    {
        $pocket     = $r->daily_pocket    ?? $r->pocket          ?? $r->pocket_amount     ?? 0;
        $meal       = $r->daily_meal      ?? $r->meal            ?? $r->meal_amount       ?? 0;
        $transport  = $r->daily_transport ?? $r->transport       ?? $r->transport_amount  ?? 0;
        $hotelRate  = $r->hotel_rate      ?? $r->hotel           ?? 0;

        return [
            (float) $pocket,
            (float) $meal,
            (float) $transport,
            (float) $hotelRate,
        ];
    }
}
