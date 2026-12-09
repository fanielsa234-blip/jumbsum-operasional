<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Event;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Display events list scoped by the authenticated user's role.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isKaryawan()) {
            $employee = $user->employee;

            $events = $employee
                ? $employee->events()
                    ->orderByDesc('event_date')
                    ->paginate(10)
                    ->withQueryString()
                : collect();

            return view('events.karyawan-index', compact('events', 'employee'));
        }

        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $dateFilter = (string) $request->query('date', '');

        $events = Event::withCount('employees')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('event_name', 'like', '%'.$search.'%')
                        ->orWhere('location', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($statusFilter, ['terjadwal', 'berlangsung', 'selesai', 'dibatalkan'], true), function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->when($dateFilter !== '', function ($query) use ($dateFilter): void {
                $query->where(function ($dateQuery) use ($dateFilter): void {
                    $dateQuery->whereDate('event_date', '<=', $dateFilter)
                        ->where(function ($endQuery) use ($dateFilter): void {
                            $endQuery->whereDate('end_date', '>=', $dateFilter)
                                ->orWhere(function ($singleDay) use ($dateFilter): void {
                                    $singleDay->whereNull('end_date')
                                        ->whereDate('event_date', '=', $dateFilter);
                                });
                        });
                });
            })
            ->orderByDesc('event_date')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', compact('events', 'search', 'statusFilter', 'dateFilter'));
    }

    /**
     * Show the form for creating a new event with employee assignments.
     */
    public function create(): View
    {
        $employees = Employee::where('status', 'aktif')
            ->orderBy('name')
            ->get();

        $assignedEmployeeIds = [];

        return view('events.create', compact('employees', 'assignedEmployeeIds'));
    }

    /**
     * Store a newly created event and its assigned employees.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        DB::transaction(function () use ($validated): void {
            $event = Event::create([
                'event_name' => $validated['event_name'],
                'event_date' => $validated['event_date'],
                'end_date' => $validated['end_date'],
                'location' => $validated['location'],
                'description' => $validated['description'],
                'status' => $validated['status'],
            ]);

            $event->employees()->sync($validated['employee_ids']);
        });

        return redirect()
            ->route('events.index')
            ->with('success', 'Data event dan penugasan karyawan berhasil ditambahkan.');
    }

    /**
     * Display the specified event details according to the user's role.
     */
    public function show(Event $event): View
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isKaryawan()) {
            $employee = $user->employee;

            if (! $employee || ! $event->employees()->where('employees.id', $employee->id)->exists()) {
                abort(403, 'Anda tidak memiliki akses untuk melihat event yang tidak ditugaskan kepada Anda.');
            }

            $event->load(['employees' => fn ($query) => $query->orderBy('name')]);

            return view('events.karyawan-show', compact('event', 'employee'));
        }

        $event->load(['employees' => fn ($query) => $query->orderBy('name')]);

        $totalTransactions = $event->sales()->count();
        $totalRevenue = (float) $event->sales()->sum('total_revenue');
        $totalPortions = (int) SaleDetail::whereHas('sale', function ($query) use ($event): void {
            $query->where('event_id', $event->id);
        })->sum('quantity');

        return view('events.show', compact('event', 'totalTransactions', 'totalPortions', 'totalRevenue'));
    }

    /**
     * Show the form for editing the specified event and its assignments.
     */
    public function edit(Event $event): View
    {
        $assignedEmployeeIds = $event->employees()->pluck('employees.id')->all();

        $employees = Employee::where(function ($query) use ($assignedEmployeeIds): void {
            $query->where('status', 'aktif');
            if ($assignedEmployeeIds !== []) {
                $query->orWhereIn('id', $assignedEmployeeIds);
            }
        })
            ->orderBy('name')
            ->get();

        return view('events.edit', compact('event', 'employees', 'assignedEmployeeIds'));
    }

    /**
     * Update the specified event and sync its employee assignments.
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        DB::transaction(function () use ($event, $validated): void {
            $event->update([
                'event_name' => $validated['event_name'],
                'event_date' => $validated['event_date'],
                'end_date' => $validated['end_date'],
                'location' => $validated['location'],
                'description' => $validated['description'],
                'status' => $validated['status'],
            ]);

            $event->employees()->sync($validated['employee_ids']);
        });

        return redirect()
            ->route('events.index')
            ->with('success', 'Data event dan penugasan karyawan berhasil diperbarui.');
    }

    /**
     * Remove the specified event from storage when safe.
     */
    public function destroy(Event $event): RedirectResponse
    {
        if ($event->sales()->exists() || $event->borrowings()->exists()) {
            return redirect()
                ->route('events.index')
                ->with('error', 'Data event tidak dapat dihapus karena sudah memiliki catatan penjualan atau peminjaman barang.');
        }

        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Data event berhasil dihapus.');
    }

    /**
     * Validate event fields and assigned employee IDs according to SRS 6.1.c & 6.2.
     *
     * @return array{
     *     event_name: string,
     *     event_date: string,
     *     end_date: string|null,
     *     location: string,
     *     description: string|null,
     *     status: string,
     *     employee_ids: array<int, int>
     * }
     */
    protected function validateEvent(Request $request): array
    {
        $validated = $request->validate(
            [
                'event_name' => ['required', 'string', 'max:100'],
                'event_date' => ['required', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
                'location' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:500'],
                'status' => ['required', 'in:terjadwal,berlangsung,selesai,dibatalkan'],
                'employee_ids' => ['nullable', 'array'],
                'employee_ids.*' => ['integer', 'exists:employees,id'],
            ],
            [
                'event_name.required' => 'Nama event wajib diisi.',
                'event_name.max' => 'Nama event maksimal 100 karakter.',
                'event_date.required' => 'Tanggal mulai event wajib diisi.',
                'event_date.date' => 'Format tanggal mulai event tidak valid.',
                'end_date.date' => 'Format tanggal selesai event tidak valid.',
                'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                'location.required' => 'Lokasi event wajib diisi.',
                'location.max' => 'Lokasi event maksimal 255 karakter.',
                'description.max' => 'Deskripsi event maksimal 500 karakter.',
                'status.required' => 'Status event wajib dipilih.',
                'status.in' => 'Status event tidak valid.',
                'employee_ids.array' => 'Format pilihan karyawan tidak valid.',
                'employee_ids.*.exists' => 'Salah satu karyawan yang dipilih tidak ditemukan di database.',
            ]
        );

        return [
            'event_name' => trim($validated['event_name']),
            'event_date' => $validated['event_date'],
            'end_date' => isset($validated['end_date']) && $validated['end_date'] !== '' ? $validated['end_date'] : null,
            'location' => trim($validated['location']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
            'status' => $validated['status'],
            'employee_ids' => array_values(array_unique(array_map('intval', $validated['employee_ids'] ?? []))),
        ];
    }
}
