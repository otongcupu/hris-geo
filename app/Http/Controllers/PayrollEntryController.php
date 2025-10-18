<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payslip;
use App\Models\PayslipItem;
use App\Models\PayrollComponent;
use App\Services\PayrollCalcService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PayrollEntryController extends Controller
{
    public function __construct(private PayrollCalcService $calc)
    {
        $this->middleware('auth');
    }

    private function ensureHr(): void
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr']), 403);
    }

    /** Form pilih / entry */
    public function create(Request $request)
    {
        $this->ensureHr();

        $employees = Employee::orderBy('full_name')->get(['id', 'nik', 'full_name']);
        $periodId  = $request->integer('period_id'); // kalau kamu punya tabel payroll_periods, sesuaikan
        $period    = $this->resolvePeriod($request); // [start,end,label]

        $components = PayrollComponent::orderBy('category')->orderBy('sort_order')->get()
            ->groupBy('category');

        return view('payroll.entry.create', compact('employees', 'period', 'periodId', 'components'));
    }

    /** Simpan / update payslip + items */
    public function store(Request $request)
    {
        $this->ensureHr();

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end'  => ['required', 'date', 'after_or_equal:period_start'],
            // items: array dynamic
        ]);

        $emp = Employee::findOrFail($data['employee_id']);
        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end   = Carbon::parse($data['period_end'])->endOfDay();

        // Ambil/ buat payslip
        $payslip = Payslip::firstOrCreate(
            ['employee_id' => $emp->id, 'period_start' => $start, 'period_end' => $end],
            ['status' => 'draft']
        );

        // Kumpulkan base components untuk kalkulasi (manual entries)
        $posted = $request->input('items', []); // items[component_id][amount|show|calc]
        $base = [];
        foreach ($posted as $cid => $row) {
            $comp = PayrollComponent::find($cid);
            if (!$comp) continue;
            // nilai manual untuk base income
            $amount = (float) ($row['amount'] ?? 0);
            $isCalc = isset($row['calc']);
            if (!$isCalc) {
                // mapping beberapa komponen ke base bila perlu:
                if (in_array($comp->code, ['BASIC', 'TJ_FUNGSIONAL', 'TJ_LAIN', 'TJ_TRANSPORT', 'TJ_KOS', 'TJ_HARIAN', 'KOMISI_THP', 'BONUS'])) {
                    $base[$comp->code] = $amount;
                }
            }
        }

        $sumAdd = 0;
        $sumRed = 0;

        // Upsert semua item
        foreach ($posted as $cid => $row) {
            $comp   = PayrollComponent::find($cid);
            if (!$comp) continue;

            $isCalc = isset($row['calc']);
            $show   = isset($row['show']);
            $manual = (float) ($row['amount'] ?? 0);

            $amount = $isCalc
                ? $this->calc->compute($comp->code, $emp, $start, $end, $base)
                : $manual;

            PayslipItem::updateOrCreate(
                ['payslip_id' => $payslip->id, 'component_id' => $cid],
                ['amount' => $amount, 'show_on_slip' => $show, 'is_calculated' => $isCalc]
            );

            if ($comp->category === 'addition')  $sumAdd += $amount;
            if ($comp->category === 'reduction') $sumRed += $amount;
        }

        // (opsional) simpan total kalau kolom tersedia di payslips
        if (Schema::hasColumn('payslips', 'total_earnings')) {
            $payslip->total_earnings  = $sumAdd;
            $payslip->total_deductions = $sumRed;
            $payslip->net_pay         = $sumAdd - $sumRed;
            $payslip->save();
        }

        return back()->with('ok', 'Payroll entry tersimpan.');
    }

    private function resolvePeriod(Request $r): array
    {
        // Default: periode gajian 16(n-1) s/d 15(n)
        $today = Carbon::today();
        $n = (int) $r->query('month', $today->month);
        $y = (int) $r->query('year',  $today->year);

        $start = Carbon::create($y, $n, 16)->subMonthNoOverflow()->startOfDay();
        $end   = Carbon::create($y, $n, 15)->endOfDay();

        return ['start' => $start, 'end' => $end, 'label' => $start->format('d M Y') . ' - ' . $end->format('d M Y')];
    }
}
