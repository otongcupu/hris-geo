<?php

namespace App\Http\Controllers;

use App\Models\{Employee, PayrollPeriod, Payslip};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;

class ReportController extends Controller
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

    // Attendance Monthly Report
    public function attendanceMonthly(Request $req)
    {
        $this->ensureHrOrAdmin();

        $month = $req->get('month'); // format: YYYY-MM
        $start = $month ? Carbon::createFromFormat('Y-m', $month)->startOfMonth() : now()->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $divisionId = $req->get('division_id');
        $locationId = $req->get('default_location_id');
        $employeeId = $req->get('employee_id');

        // Ambil employee aktif + filter
        $employees = Employee::query()
            ->with(['division', 'location'])
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->when($locationId, fn($q) => $q->where('default_location_id', $locationId))
            ->when($employeeId, fn($q) => $q->where('id', $employeeId))
            ->where('employment_status', 'active')
            ->orderBy('full_name')
            ->get(['id', 'nik', 'full_name', 'division_id', 'default_location_id']);

        if ($employees->isEmpty()) {
            return view('reports.attendance_monthly', [
                'rows' => collect(),
                'employees' => collect(),
                'start' => $start,
                'end' => $end,
                'filters' => compact('month', 'divisionId', 'locationId', 'employeeId')
            ]);
        }

        $empIds = $employees->pluck('id')->all();

        // Aggregate presences per employee in month
        // Kode yang kita rekap: IN, DT, IDT, PA, IPA, TCK, TCM, CT, CTD, CK, SD, DLK, MK, HB, OF
        $codes = ['IN', 'DT', 'IDT', 'PA', 'IPA', 'TCK', 'TCM', 'CT', 'CTD', 'CK', 'SD', 'DLK', 'MK', 'HB', 'OF'];

        $selects = ['p.employee_id'];
        foreach ($codes as $c) {
            $alias = strtolower($c) . '_cnt';
            $selects[] = DB::raw("SUM(CASE WHEN pc.code = '{$c}' THEN 1 ELSE 0 END) AS {$alias}");
        }
        // total hadir “positif” (opsional)
        $selects[] = DB::raw("COUNT(*) AS total_rows");

        $agg = DB::table('presences as p')
            ->join('presence_codes as pc', 'pc.id', '=', 'p.status_code_id')
            ->select($selects)
            ->whereBetween('p.date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('p.employee_id', $empIds)
            ->groupBy('p.employee_id')
            ->get()
            ->keyBy('employee_id');

        // gabung ke employees dan hitung metrik turunan
        $rows = $employees->map(function ($e) use ($agg) {
            $a = $agg->get($e->id);
            $get = fn($k) => (int)($a->{$k} ?? 0);

            $dt  = $get('dt_cnt');
            $tck = $get('tck_cnt');
            $tcm = $get('tcm_cnt');
            $idt = $get('idt_cnt');

            // Terlambat (report): DT + TCK + TCM (PA tidak dihitung)
            $late = $dt + $tck + $tcm;

            // Absen (report header): MK + CTD
            $absen = $get('mk_cnt') + $get('ctd_cnt');

            return (object)[
                'employee_id' => $e->id,
                'nik'         => $e->nik,
                'name'        => $e->full_name,
                'division'    => $e->division?->name,
                'location'    => $e->location?->name,

                // counts per code
                'IN'  => $get('in_cnt'),
                'DT'  => $dt,
                'IDT' => $idt,
                'PA'  => $get('pa_cnt'),
                'IPA' => $get('ipa_cnt'),
                'TCK' => $tck,
                'TCM' => $tcm,
                'CT'  => $get('ct_cnt'),
                'CTD' => $get('ctd_cnt'),
                'CK'  => $get('ck_cnt'),
                'SD'  => $get('sd_cnt'),
                'DLK' => $get('dlk_cnt'),
                'MK'  => $get('mk_cnt'),
                'HB'  => $get('hb_cnt'),
                'OF'  => $get('of_cnt'),

                'late_total'  => $late,
                'absent_total' => $absen,
            ];
        });

        return view('reports.attendance_monthly', [
            'rows' => $rows,
            'employees' => $employees,
            'start' => $start,
            'end' => $end,
            'filters' => [
                'month' => $start->format('Y-m'),
                'divisionId' => $divisionId,
                'locationId' => $locationId,
                'employeeId' => $employeeId
            ]
        ]);
    }

    public function attendanceMonthlyCsv(Request $req): StreamedResponse
    {
        $this->ensureHrOrAdmin();
        // Reuse logic dengan memanggil action di atas secara ringkas
        $req2 = Request::create('', 'GET', $req->all());
        $view = $this->attendanceMonthly($req2);
        $data = $view->getData();
        /** @var \Illuminate\Support\Collection $rows */
        $rows = collect($data['rows'] ?? []);

        $start = $data['start'];
        $end = $data['end'];
        $filename = 'attendance_' . $start->format('Y-m') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NIK', 'Nama', 'Divisi', 'Lokasi', 'IN', 'DT', 'IDT', 'PA', 'IPA', 'TCK', 'TCM', 'CT', 'CTD', 'CK', 'SD', 'DLK', 'MK', 'HB', 'OF', 'Terlambat', 'Absen']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->nik,
                    $r->name,
                    $r->division,
                    $r->location,
                    $r->IN,
                    $r->DT,
                    $r->IDT,
                    $r->PA,
                    $r->IPA,
                    $r->TCK,
                    $r->TCM,
                    $r->CT,
                    $r->CTD,
                    $r->CK,
                    $r->SD,
                    $r->DLK,
                    $r->MK,
                    $r->HB,
                    $r->OF,
                    $r->late_total,
                    $r->absent_total
                ]);
            }
            fclose($out);
        }, $filename, $headers);
    }

    // Payroll Summary Report
    public function payrollSummary(Request $req)
    {
        $this->ensureHrOrAdmin();

        $periodId = $req->get('period_id');
        $period = $periodId
            ? PayrollPeriod::findOrFail($periodId)
            : PayrollPeriod::orderByDesc('end_date')->first();

        $periods = PayrollPeriod::orderByDesc('end_date')->get();

        $items = collect();
        if ($period) {
            $q = trim($req->get('q', ''));
            $items = Payslip::where('period_id', $period->id)
                ->when($q, fn($qq) => $qq->where(function ($w) use ($q) {
                    $w->where('employee_name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%");
                }))
                ->orderBy('employee_name')
                ->get();
        }

        // Total footer
        $tot = (object)[
            'gross' => $items->sum('gross_income'),
            'ded'   => $items->sum('total_deduction'),
            'net'   => $items->sum('net_income'),
            'ot'    => $items->sum('ot_amount'),
            'late'  => $items->sum('penalty_late'),
            'abs'   => $items->sum('deduction_absent'),
            'kes'   => $items->sum('deduction_bpjs_kes'),
            'tk'    => $items->sum('deduction_bpjs_tk'),
        ];

        return view('reports.payroll_summary', compact('period', 'periods', 'items', 'tot'));
    }

    public function payrollSummaryCsv(Request $req): StreamedResponse
    {
        $this->ensureHrOrAdmin();

        $period = PayrollPeriod::findOrFail($req->get('period_id'));
        $items = Payslip::where('period_id', $period->id)->orderBy('employee_name')->get();
        $filename = 'payroll_' . $period->label . '.csv';

        $headers = ['Content-Type' => 'text/csv', 'Content-Disposition' => "attachment; filename=\"{$filename}\""];

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NIK', 'Nama', 'Gaji Pokok', 'Tunj. Grading', 'Tunj. Jabatan', 'Lembur', 'Denda Telat', 'Pot. Absen', 'BPJS Kes', 'BPJS TK', 'Gross', 'Total Potongan', 'Net']);
            foreach ($items as $ps) {
                fputcsv($out, [
                    $ps->nik,
                    $ps->employee_name,
                    $ps->basic_salary,
                    $ps->allow_grade,
                    $ps->allow_position,
                    $ps->ot_amount,
                    $ps->penalty_late,
                    $ps->deduction_absent,
                    $ps->deduction_bpjs_kes,
                    $ps->deduction_bpjs_tk,
                    $ps->gross_income,
                    $ps->total_deduction,
                    $ps->net_income,
                ]);
            }
            fclose($out);
        }, $filename, $headers);
    }
}
