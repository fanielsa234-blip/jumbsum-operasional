<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Display a paginated list of employees with optional search filtering.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');

        $employees = Employee::with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('address', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($statusFilter, ['aktif', 'nonaktif'], true), function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', compact('employees', 'search', 'statusFilter'));
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): View
    {
        $availableUsers = $this->availableKaryawanUsers();

        return view('employees.create', compact('availableUsers'));
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployee($request);

        Employee::create($validated);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    /**
     * Display the specified employee details and assigned events.
     */
    public function show(Employee $employee): View
    {
        $employee->load([
            'user',
            'events' => fn ($query) => $query->orderByDesc('event_date'),
        ]);

        return view('employees.show', compact('employee'));
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee): View
    {
        $availableUsers = $this->availableKaryawanUsers($employee);

        return view('employees.edit', compact('employee', 'availableUsers'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $this->validateEmployee($request, $employee);

        $employee->update($validated);

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /**
     * Remove the specified employee from storage when safe.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->sales()->exists() || $employee->borrowings()->exists()) {
            return redirect()
                ->route('employees.index')
                ->with('error', 'Data karyawan tidak dapat dihapus karena memiliki riwayat penjualan atau peminjaman. Ubah status menjadi nonaktif jika karyawan sudah tidak bertugas.');
        }

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil dihapus.');
    }

    /**
     * Validate employee input according to SRS 6.1 & 6.2 rules.
     *
     * @return array{name: string, phone: string, address: string, status: string, user_id: int|null}
     */
    protected function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s]+$/'],
                'phone' => ['required', 'digits_between:10,15'],
                'address' => ['required', 'string', 'max:255'],
                'status' => ['required', 'in:aktif,nonaktif'],
                'user_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('users', 'id')->where('role', 'karyawan'),
                    Rule::unique('employees', 'user_id')->ignore($employee?->id),
                ],
            ],
            [
                'name.required' => 'Nama karyawan wajib diisi.',
                'name.max' => 'Nama karyawan maksimal 100 karakter.',
                'name.regex' => 'Nama karyawan hanya boleh berisi huruf dan spasi.',
                'phone.required' => 'Nomor telepon wajib diisi.',
                'phone.digits_between' => 'Nomor telepon harus berupa angka 10 hingga 15 digit.',
                'address.required' => 'Alamat wajib diisi.',
                'address.max' => 'Alamat maksimal 255 karakter.',
                'status.required' => 'Status karyawan wajib dipilih.',
                'status.in' => 'Status karyawan tidak valid.',
                'user_id.exists' => 'Akun login yang dipilih harus memiliki role karyawan.',
                'user_id.unique' => 'Akun login tersebut sudah terhubung ke karyawan lain.',
            ]
        );

        return [
            'name' => trim($validated['name']),
            'phone' => $validated['phone'],
            'address' => trim($validated['address']),
            'status' => $validated['status'],
            'user_id' => isset($validated['user_id']) && $validated['user_id'] !== '' ? (int) $validated['user_id'] : null,
        ];
    }

    /**
     * Fetch karyawan user accounts available to be linked with an employee profile.
     *
     * @return Collection<int, User>
     */
    protected function availableKaryawanUsers(?Employee $employee = null): Collection
    {
        return User::where('role', 'karyawan')
            ->where(function ($query) use ($employee): void {
                $query->whereDoesntHave('employee');
                if ($employee && $employee->user_id) {
                    $query->orWhere('id', $employee->user_id);
                }
            })
            ->orderBy('name')
            ->get();
    }
}
