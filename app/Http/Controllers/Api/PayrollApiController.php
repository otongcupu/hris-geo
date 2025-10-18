<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PayslipResource;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Http\Request;

class PayrollApiController extends Controller
{
    /**
     * GET /api/v1/payroll/periods
     * Daftar periode gaji (read-only), urut terbaru.
     */
    public function periods(Request $request)
    {
        // bisa di-expose semuanya (HR/Admin akan melihat semuanya; employee juga boleh melihat daftar periode)
        $periods = PayrollPeriod::query()
            ->orderByDesc('start_date')
            ->limit(36) // 3 tahun ke belakang misalnya
            ->get(['id', 'code', 'start_date', 'end_date', 'pay_date']);

        return response()->json([
            'data' => $periods->map(fn($p) => [
                'id'         => $p->id,
                'code'       => $p->code,        // mis. "2025-09 (16 Aug – 15 Sep)"
                'start_date' => (string) $p->start_date,
                'end_date'   => (string) $p->end_date,
                'pay_date'   => optional($p->pay_date)->toDateString(),
            ]),
        ]);
    }

    /**
     * GET /api/v1/payslips
     * List payslip milik saya (read-only).
     * QS: ?period_id=123&page=1
     */
    public function index(Request $request)
    {
        $user = $this->authUser($request);
        $emp  = $user?->employee;
        abort_unless($emp, 403);

        $q = Payslip::query()
            ->where('employee_id', $emp->id)
            ->with('period:id,code,start_date,end_date,pay_date')
            ->orderByDesc('id');

        if ($request->filled('period_id')) {
            $q->where('period_id', $request->integer('period_id'));
        }

        $list = $q->paginate(20);

        return response()->json([
            'data' => PayslipResource::collection($list)->resolve(), // array plain
            'meta' => [
                'current_page' => $list->currentPage(),
                'per_page'     => $list->perPage(),
                'total'        => $list->total(),
            ],
        ]);
    }

    /**
     * GET /api/v1/payslips/{id}
     * Detail payslip milik saya (read-only).
     */
    public function show(Request $request, int $id)
    {
        $user = $this->authUser($request);
        $emp  = $user?->employee;
        abort_unless($emp, 403);

        $payslip = Payslip::with([
            'period:id,code,start_date,end_date,pay_date',
            'items:id,payslip_id,code,label,amount,is_earning,show_on_payslip',
        ])
            ->where('employee_id', $emp->id)
            ->findOrFail($id);

        return new PayslipResource($payslip, includeItems: true);
    }

    // ---------------- helpers ----------------

    private function authUser(Request $request): ?User
    {
        $u = $request->user();
        if ($u instanceof User) return $u;
        return $u ? User::find($u->getAuthIdentifier()) : null;
    }
}
