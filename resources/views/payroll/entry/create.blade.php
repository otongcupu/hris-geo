@extends('layouts.adminlte')
@section('title', 'Payroll Entry')
@section('page-title', 'Create / Edit Payroll Record')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif
    @if (session('warn'))
        <div class="alert alert-warning">{{ session('warn') }}</div>
    @endif

    <form method="post" action="{{ route('payroll.entry.store') }}" id="entryForm">
        @csrf
        <div class="card mb-3">
            <div class="card-body row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Employee</label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">-- pilih karyawan --</option>
                        @foreach ($employees as $e)
                            <option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->nik }} — {{ $e->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Period</label>
                    <div class="input-group">
                        <input type="date" name="period_start" value="{{ old('period_start', $period['start']->toDateString()) }}" class="form-control" required>
                        <span class="input-group-text">s/d</span>
                        <input type="date" name="period_end" value="{{ old('period_end', $period['end']->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="form-text">Default: 16(n-1)–15(n) → {{ $period['label'] }}</div>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-primary">
                        <i class="fa-solid fa-save me-1"></i> Simpan
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- ADDITION --}}
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Addition Component</div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th class="text-end" style="width:120px;">Amount</th>
                                    <th style="width:56px;">Slip</th>
                                    <th style="width:56px;">Calc</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($components['addition'] ?? collect() as $c)
                                    <tr>
                                        <td>{{ $c->name }}</td>
                                        <td class="text-end">
                                            <input type="number" step="0.01" name="items[{{ $c->id }}][amount]" class="form-control form-control-sm text-end amount-input money-input" value="0">
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][show]" class="form-check-input" {{ $c->default_show_on_slip ? 'checked' : '' }}>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][calc]" class="form-check-input calc-toggle" {{ $c->default_is_calculated ? 'checked' : '' }}>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- REDUCTION --}}
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Reduction Component</div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th class="text-end" style="width:120px;">Amount</th>
                                    <th style="width:56px;">Slip</th>
                                    <th style="width:56px;">Calc</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($components['reduction'] ?? collect() as $c)
                                    <tr>
                                        <td>{{ $c->name }}</td>
                                        <td class="text-end">
                                            <input type="number" step="0.01" name="items[{{ $c->id }}][amount]" class="form-control form-control-sm text-end amount-input" value="0">
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][show]" class="form-check-input" {{ $c->default_show_on_slip ? 'checked' : '' }}>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][calc]" class="form-check-input calc-toggle" {{ $c->default_is_calculated ? 'checked' : '' }}>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- CUSTOM --}}
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header fw-semibold">Custom Component</div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th class="text-end" style="width:120px;">Amount</th>
                                    <th style="width:56px;">Slip</th>
                                    <th style="width:56px;">Calc</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($components['custom'] ?? collect() as $c)
                                    <tr>
                                        <td>{{ $c->name }}</td>
                                        <td class="text-end">
                                            <input type="number" step="0.01" name="items[{{ $c->id }}][amount]" class="form-control form-control-sm text-end amount-input" value="0">
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][show]" class="form-check-input" {{ $c->default_show_on_slip ? 'checked' : '' }}>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" name="items[{{ $c->id }}][calc]" class="form-check-input calc-toggle" {{ $c->default_is_calculated ? 'checked' : '' }}>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Totals (preview sederhana) --}}
        <div class="card mt-3">
            <div class="card-body d-flex gap-3 flex-wrap">
                <div><strong>Total Addition:</strong> <span id="totAdd">0</span></div>
                <div><strong>Total Reduction:</strong> <span id="totRed">0</span></div>
                <div class="ms-auto fs-5"><strong>Net:</strong> <span id="totNet">0</span></div>
            </div>
        </div>
    </form>

    @push('scripts')
        <script>
            // Disable amount jika "Calc" dicentang
            const form = document.getElementById('entryForm');

            function syncCalcState() {
                form.querySelectorAll('tr').forEach(tr => {
                    const calc = tr.querySelector('.calc-toggle');
                    const amt = tr.querySelector('.amount-input');
                    if (calc && amt) {
                        amt.readOnly = calc.checked;
                        if (calc.checked) {
                            amt.classList.add('bg-body-secondary');
                        } else {
                            amt.classList.remove('bg-body-secondary');
                        }
                    }
                });
            }

            function fmt(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n || 0));
            }

            function recalcTotals() {
                let add = 0,
                    red = 0;
                document.querySelectorAll('.card:has(.table) tbody tr').forEach(tr => {
                    const name = tr.cells[0]?.innerText?.trim().toLowerCase() || '';
                    const amt = parseFloat(tr.querySelector('.amount-input')?.value || '0');
                    const col = tr.closest('.col-lg-4')?.querySelector('.card-header')?.innerText?.toLowerCase() || '';
                    if (col.includes('addition')) add += amt;
                    else if (col.includes('reduction')) red += amt;
                });
                document.getElementById('totAdd').innerText = fmt(add);
                document.getElementById('totRed').innerText = fmt(red);
                document.getElementById('totNet').innerText = fmt(add - red);
            }
            form.addEventListener('change', e => {
                if (e.target.classList.contains('calc-toggle')) syncCalcState();
                if (e.target.classList.contains('amount-input') || e.target.classList.contains('calc-toggle')) recalcTotals();
            });
            syncCalcState();
            recalcTotals();
        </script>

        <script>
            const LOCALE = 'id-ID';
            const DECIMALS = 2;

            // Parse string "1.234,56" → 1234.56
            function parseMoney(s) {
                if (typeof s !== 'string') s = (s ?? '').toString();
                s = s.trim().replace(/\s/g, '');
                // hilangkan pemisah ribuan (.)
                s = s.replace(/\./g, '');
                // ubah koma jadi titik utk desimal
                s = s.replace(',', '.');
                let n = parseFloat(s);
                return isNaN(n) ? 0 : n;
            }

            // Format number → "1.234,56"
            function formatMoney(n, dec = DECIMALS) {
                return new Intl.NumberFormat(LOCALE, {
                    minimumFractionDigits: dec,
                    maximumFractionDigits: dec
                }).format(Number(n || 0));
            }

            // ====== Sync "Calc" (hitung otomatis) ======
            const form = document.getElementById('entryForm');

            function syncCalcState() {
                form.querySelectorAll('tr').forEach(tr => {
                    const calc = tr.querySelector('.calc-toggle');
                    const amt = tr.querySelector('.money-input');
                    if (!amt) return;
                    const isCalc = calc && calc.checked;
                    amt.readOnly = !!isCalc;
                    amt.classList.toggle('bg-body-secondary', !!isCalc);
                    if (isCalc) {
                        // Saat auto-calc, tampilkan 0 (nanti server hitung)
                        amt.value = formatMoney(0);
                    }
                });
            }

            // ====== Recalculate totals (pakai parseMoney) ======
            function fmt(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n || 0));
            }

            function recalcTotals() {
                let add = 0,
                    red = 0;
                document.querySelectorAll('.col-lg-4').forEach(col => {
                    const header = col.querySelector('.card-header')?.innerText?.toLowerCase() || '';
                    col.querySelectorAll('.money-input').forEach(inp => {
                        const val = parseMoney(inp.value);
                        if (header.includes('addition')) add += val;
                        else if (header.includes('reduction')) red += val;
                    });
                });
                document.getElementById('totAdd').innerText = fmt(add.toFixed(2));
                document.getElementById('totRed').innerText = fmt(red.toFixed(2));
                document.getElementById('totNet').innerText = fmt((add - red).toFixed(2));
            }

            // ====== Hook semua money input ======
            document.querySelectorAll('.money-input').forEach(inp => {
                // Inisialisasi tampilan berformat
                inp.value = formatMoney(parseMoney(inp.value));

                // Saat fokus: tampilkan angka mentah biar enak edit, lalu select all
                inp.addEventListener('focus', () => {
                    inp.value = parseMoney(inp.value).toFixed(DECIMALS).replace(/\.00$/, ''); // tampil tanpa pemisah ribuan
                    inp.select();
                });

                // Saat blur: format pakai pemisah ribuan
                inp.addEventListener('blur', () => {
                    inp.value = formatMoney(parseMoney(inp.value));
                    recalcTotals();
                });

                // Saat mengetik: jangan format agar caret tidak lompat; tetap hitung total live
                inp.addEventListener('input', () => {
                    recalcTotals();
                });
            });

            // Pastikan sebelum submit, semua angka kembali ke bentuk mentah (dengan titik desimal)
            form.addEventListener('submit', () => {
                document.querySelectorAll('.money-input').forEach(inp => {
                    inp.value = parseMoney(inp.value).toFixed(DECIMALS);
                });
            });

            // Init
            syncCalcState();
            recalcTotals();

            form.addEventListener('change', e => {
                if (e.target.classList.contains('calc-toggle')) {
                    syncCalcState();
                    recalcTotals();
                }
                if (e.target.classList.contains('money-input')) {
                    /* handled by input/blur */
                }
            });
        </script>
    @endpush
@endsection
