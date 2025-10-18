<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Carbon\Carbon;
use App\Models\LeaveRequest;
use App\Models\AttendanceAdjustment;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();
        $emp  = $user->employee;
        abort_unless($emp, 404, 'Data karyawan tidak ditemukan.');

        // Periode tahun berjalan
        $start = Carbon::now()->startOfYear()->toDateString();
        $end   = Carbon::now()->endOfYear()->toDateString();

        // 1) Cuti tahunan yang di-APPROVE pada tahun berjalan
        $approvedLeaves = LeaveRequest::query()
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            // kalau tipe cuti tahunan kamu punya kolom 'type' / 'category', filter di sini (opsional)
            // ->where('type', 'annual')
            ->whereBetween('start_date', [$start, $end])
            ->get();

        $usedFromLeaves = $approvedLeaves->sum(function ($l) {
            // pakai kolom 'days' kalau ada; fallback hitung (end - start + 1)
            if (isset($l->days) && $l->days > 0) return (int) $l->days;
            $s = Carbon::parse($l->start_date);
            $e = Carbon::parse($l->end_date);
            return $s->diffInDaysFiltered(fn($d) => true, $e) + 1; // kalender penuh
        });

        // 2) Adjustment yang setara 'CT' (Cuti Tahunan) pada tahun berjalan
        // Sesuaikan nama kolom model adjustment kamu:
        // asumsi: table punya kolom 'code' (CT/SD/CTD/...), dan 'date' (tiap hari 1 row)
        $ctAdjustments = AttendanceAdjustment::query()
            ->where('employee_id', $emp->id)
            ->where(function ($q) {
                $q->where('to_code_id', 'CT')
                    ->orWhere('from_code_id', 'CT'); // jaga-jaga naming berbeda
            })
            ->whereBetween('date', [$start, $end])
            ->get();

        $usedFromAdj = max(0, $ctAdjustments->count());

        // Hak cuti tahunan default
        $entitlement = 12;

        $usedTotal   = (int) $usedFromLeaves + (int) $usedFromAdj;
        $remaining   = max(0, $entitlement - $usedTotal);

        // Avatar
        // $avatarUrl = $emp->photo_path
        //     ? Storage::disk('public')->url($emp->photo_path)
        //     : asset('images/avatar-placeholder.png');

        // Riwayat cuti untuk tab (gabungkan leaves approved + adj CT)
        $historyLeaves = $approvedLeaves->map(function ($l) {
            return [
                'date'   => sprintf('%s — %s', $l->start_date, $l->end_date),
                'label'  => 'Cuti Tahunan', // atau pakai mapping type
                'days'   => isset($l->days) ? (int) $l->days : (Carbon::parse($l->start_date)->diffInDays(Carbon::parse($l->end_date)) + 1),
                'status' => strtoupper($l->status),
            ];
        });

        $historyAdj = $ctAdjustments->map(function ($a) {
            return [
                'date'   => $a->date,
                'label'  => 'Adjustment: CT',
                'days'   => 1,
                'status' => 'APPROVED', // sesuaikan jika kamu punya kolom status
            ];
        });

        $history = $historyLeaves->concat($historyAdj)
            ->sortBy('date')
            ->values();

        return view('profile.show', compact(
            'user',
            'emp',
            //'avatarUrl',
            'entitlement',
            'usedTotal',
            'remaining',
            'approvedLeaves',
            'ctAdjustments',
            'history'
        ));
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
