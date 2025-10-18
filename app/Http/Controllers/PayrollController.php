<?php

namespace App\Http\Controllers;

use App\Models\{PayrollPeriod, Payslip, Employee};
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $svc)
    {
        $this->middleware('auth');
    }

    private function ensureHrOrAdmin()
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin', 'hr']), 403);
    }

    // List periode
    public function periods()
    {
        $this->ensureHrOrAdmin();
        $periods = PayrollPeriod::orderByDesc('start_date')->paginate(12);
        return view('payroll.periods', compact('periods'));
    }

    // Form buat periode (label otomatis)
    public function createPeriod()
    {
        $this->ensureHrOrAdmin();
        // default: periode bulan berjalan (16 prev month – 15 current)
        $today = now();
        $start = $today->copy()->day(16)->subMonthNoOverflow(); // 16-(n-1)
        $end   = $today->copy()->day(15);                       // 15-n
        if ($today->day < 16) { // bila masih sebelum 16, mundurkan sebulan
            $start = $today->copy()->subMonthNoOverflow()->day(16)->subMonthNoOverflow();
            $end   = $today->copy()->subMonthNoOverflow()->day(15);
        }
        $label = $end->format('Y-m'); // contoh "2025-09"
        $pay   = $end->copy()->day(28);

        return view('payroll.period_create', compact('label', 'start', 'end', 'pay'));
    }

    public function storePeriod(Request $req)
    {
        $this->ensureHrOrAdmin();
        $data = $req->validate([
            'label' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pay_date' => ['nullable', 'date'],
        ]);
        $period = $this->svc->generatePeriod($data['label'], new \Carbon\Carbon($data['start_date']), new \Carbon\Carbon($data['end_date']), $data['pay_date'] ? new \Carbon\Carbon($data['pay_date']) : null, Auth::id());
        return redirect()->route('payroll.payslips', $period)->with('ok', 'Periode dibuat & draft slip digenerate.');
    }

    // List payslips suatu periode (+ filter karyawan)
    public function payslips(PayrollPeriod $period, Request $req)
    {
        $this->ensureHrOrAdmin();
        $q = trim($req->get('q', ''));
        $items = Payslip::where('period_id', $period->id)
            ->when($q, fn($qq) => $qq->where(function ($w) use ($q) {
                $w->where('employee_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
            }))
            ->orderBy('employee_name')->paginate(20)->withQueryString();
        return view('payroll.payslips_index', compact('period', 'items', 'q'));
    }

    // Detail + edit manual komponen tidak melekat
    public function showPayslip(PayrollPeriod $period, Payslip $payslip)
    {
        $this->ensureHrOrAdmin();
        abort_unless($payslip->period_id === $period->id, 404);
        return view('payroll.payslip_show', compact('period', 'payslip'));
    }

    public function updatePayslip(PayrollPeriod $period, Payslip $payslip, Request $req)
    {
        $this->ensureHrOrAdmin();
        abort_unless($payslip->period_id === $period->id, 404);

        $data = $req->validate([
            // editables:
            'basic_salary'      => ['required', 'numeric', 'min:0'],
            'allow_grade'       => ['required', 'numeric', 'min:0'],
            'allow_position'    => ['required', 'numeric', 'min:0'],
            'allow_operational' => ['nullable', 'numeric', 'min:0'],
            'allow_kos'         => ['nullable', 'numeric', 'min:0'],
            'allow_bbm'         => ['nullable', 'numeric', 'min:0'],
            'allow_other'       => ['nullable', 'numeric', 'min:0'],
            'allow_facility'    => ['nullable', 'numeric', 'min:0'],
            'allow_rapelan'     => ['nullable', 'numeric', 'min:0'],
            'deduction_loan'    => ['nullable', 'numeric', 'min:0'],
            'deduction_kigb'    => ['nullable', 'numeric', 'min:0'],
        ]);

        // Recompute totals setelah update manual
        $p = $payslip->fill($data);
        $gross = ($p->basic_salary + $p->allow_grade + $p->allow_position)
            + $p->allow_operational + $p->allow_kos + $p->allow_bbm + $p->allow_other + $p->allow_facility + $p->allow_rapelan
            + $p->ot_amount;
        $totalDed = $p->penalty_late + $p->deduction_absent + $p->deduction_loan + $p->deduction_bpjs_kes + $p->deduction_bpjs_tk + $p->deduction_kigb;
        $p->gross_income = $gross;
        $p->total_deduction = $totalDed;
        $p->net_income = $gross - $totalDed;
        $p->save();

        return back()->with('ok', 'Payslip diperbarui.');
    }
}
