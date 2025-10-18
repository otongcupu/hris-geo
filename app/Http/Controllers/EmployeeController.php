<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use App\Models\User;
use App\Models\Division;
use App\Models\City;
use App\Models\Location;
use App\Models\WorkGroup;
use App\Models\WorkShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class EmployeeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function ensureAdmin(): void
    {
        $u = Auth::user();
        abort_unless($u && in_array($u->role, ['admin']), 403);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureAdmin();
        $q = trim($request->get('q', ''));
        $items = Employee::with(['division', 'city', 'defaultLocation', 'workGroup', 'workShift'])
            ->when($q, function ($qq) use ($q) {
                $qq->where('full_name', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%");
            })
            ->orderBy('full_name')
            ->paginate(10)->withQueryString();

        return view('employees.index', compact('items', 'q'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
        $emp = new Employee(['employment_status' => 'active']);
        return view('employees.create', $this->formData(compact('emp')));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeRequest $request)
    {
        $this->ensureAdmin();
        $data = $this->persistable($request);

        DB::transaction(function () use ($request, $data) {
            // 1) simpan employee
            /** @var Employee $emp */
            $emp = Employee::create($data);

            // ← NEW: multi-lokasi (pivot employee_location)
            $emp->allowedLocations()->sync($request->input('allowed_location_ids', []));

            // upload foto jika ada
            if ($request->hasFile('photo')) {
                $emp->photo_path = $this->storePhoto($request);
                $emp->save();
            }

            // 2) (opsional) buat akun user (username=NIK, pwd=dob ddmmyyyy)
            if ($request->boolean('create_login', true)) {
                // cegah tabrakan username dengan user lain
                if (User::where('username', $emp->nik)->exists()) {
                    throw ValidationException::withMessages([
                        'nik' => 'Username sudah dipakai akun lain.',
                    ]);
                }
                $pwd = $emp->dob->format('dmY'); // ddmmyyyy
                $user = User::create([
                    'name'        => $emp->full_name,
                    'username'    => $emp->nik,
                    'password'    => Hash::make($pwd),
                    'employee_id' => $emp->id,
                    'is_active'   => true,
                ]);
                // role employee
                if (! $user->hasRole('employee')) $user->assignRole('employee');
            }
        });

        return redirect()->route('employees.index')->with('ok', 'Employee berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Employee $employee)
    {
        $employee->load([
            'division:id,name',
            'defaultLocation:id,code,name,lat,lng,radius_meters',
            'allowedLocations:id,code,name,lat,lng,radius_meters',
            'workGroup:id,name',
            'workShift:id,name,start_time,end_time',
            'user:id,username,is_active',
        ]);

        return view('employees.show', compact('employee'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Employee $employee)
    {
        $this->ensureAdmin();
        $emp = $employee;
        $divisions  = Division::pluck('name', 'id');
        $cities     = City::pluck('name', 'id'); // kalau kamu butuh
        $locations  = Location::orderBy('name')->get(['id', 'code', 'name']);
        $workGroups = WorkGroup::pluck('name', 'id');
        $workShifts = WorkShift::pluck('name', 'id');

        $employee->load('allowedLocations'); // ← penting
        return view('employees.edit', $this->formData(compact('emp')));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeRequest $request, Employee $employee)
    {
        $this->ensureAdmin();
        $data = $this->persistable($request);

        DB::transaction(function () use ($request, $employee, $data) {
            $oldNik = $employee->nik;
            $employee->update($data);

            // multi-lokasi
            $employee->allowedLocations()->sync($request->input('allowed_location_ids', []));

            if ($request->hasFile('photo')) {
                $employee->photo_path = $this->storePhoto($request);
                $employee->save();
            }

            // sinkron user
            /** @var User|null $user */
            $user = $employee->user; // relasi: hasOne di model User->employee_id
            if ($user) {
                // kalau NIK berubah, update username (pastikan tidak tabrakan)
                if ($oldNik !== $employee->nik) {
                    if (User::where('username', $employee->nik)->where('id', '!=', $user->id)->exists()) {
                        throw ValidationException::withMessages([
                            'nik' => 'Username baru tabrakan dengan akun lain.',
                        ]);
                    }
                    $user->username = $employee->nik;
                }
                // nama tampil
                $user->name = $employee->full_name;
                // status employment → bisa nonaktifkan user jika resign
                $user->is_active = ($employee->employment_status === 'active');
                $user->save();
                // reset password ke DOB jika diminta
                if ($request->boolean('reset_password_to_dob')) {
                    $user->password = Hash::make($employee->dob->format('dmY'));
                    $user->save();
                }
            } else {
                // tidak ada user, buat jika diminta
                if ($request->boolean('create_login', true)) {
                    if (User::where('username', $employee->nik)->exists()) {
                        throw ValidationException::withMessages([
                            'nik' => 'Username sudah dipakai akun lain.',
                        ]);
                    }
                    $pwd = $employee->dob->format('dmY');
                    $new = User::create([
                        'name'        => $employee->full_name,
                        'username'    => $employee->nik,
                        'password'    => Hash::make($pwd),
                        'employee_id' => $employee->id,
                        'is_active'   => ($employee->employment_status === 'active'),
                    ]);
                    if (! $new->hasRole('employee')) $new->assignRole('employee');
                }
            }
        });
        return redirect()->route('employees.index')->with('ok', 'Employee berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        $this->ensureAdmin();
        DB::transaction(function () use ($employee) {
            // soft delete employee
            $employee->delete();

            // nonaktifkan akun user terkait (jangan hapus, utk audit)
            if ($employee->user) {
                $employee->user->is_active = false;
                $employee->user->save();
            }
        });

        return redirect()->route('employees.index')->with('ok', 'Employee berhasil dihapus (dinonaktifkan).');
    }

    // ================= helpers =================

    private function persistable(EmployeeRequest $request): array
    {
        // jika fire_date terisi, paksa status resign; jika kosong, biarkan dari input
        $employment_status = $request->input('employment_status');
        if ($request->filled('fire_date')) {
            $employment_status = 'resign';
        }

        return [
            'nik' => $request->nik,
            'full_name' => $request->full_name,
            'dob' => $request->dob,
            'gender' => $request->gender,

            'division_id' => $request->division_id,
            'position' => $request->position,
            'city_id' => $request->city_id,
            'default_location_id' => $request->default_location_id,
            'allowed_location_ids' => ['sometimes', 'array'],  // (lihat poin #2)
            'allowed_location_ids.*' => ['integer', 'exists:locations,id'],
            'work_group_id' => $request->work_group_id,
            'work_shift_id' => $request->work_shift_id,

            'hire_date' => $request->hire_date,
            'fire_date' => $request->fire_date,
            'employment_status' => $employment_status,
        ];
    }

    private function formData(array $extra = []): array
    {
        $divisions = Division::orderBy('name')->get();
        $cities = City::orderBy('province')->orderBy('name')->get();
        $locations = Location::orderBy('code')->get();
        $workGroups = WorkGroup::orderBy('name')->get();
        $workShifts = WorkShift::orderBy('start_time')->get();

        return array_merge($extra, compact('divisions', 'cities', 'locations', 'workGroups', 'workShifts'));
    }

    private function storePhoto(EmployeeRequest $request): string
    {
        $path = 'employees/' . now()->format('Y/m');
        $ext = $request->file('photo')->getClientOriginalExtension();
        $name = 'emp_' . uniqid() . '.' . $ext;
        return $request->file('photo')->storeAs($path, $name, 'public');
    }
}
