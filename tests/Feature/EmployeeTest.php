<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_karyawan_cannot_access_employee_management(): void
    {
        $this->seed(UserSeeder::class);
        $karyawan = User::where('role', 'karyawan')->firstOrFail();

        $this->get(route('employees.index'))->assertRedirect(route('login'));

        $this->actingAs($karyawan)
            ->get(route('employees.index'))
            ->assertForbidden();

        $this->actingAs($karyawan)
            ->post(route('employees.store'), [])
            ->assertForbidden();
    }

    public function test_owner_and_admin_can_crud_employees_and_link_user_account(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $unlinkedKaryawanUser = User::create([
            'name' => 'Siti Rahma',
            'username' => 'sitirahma',
            'email' => 'siti@jumbsum.com',
            'password' => Hash::make('Jumbsum@2026'),
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        // Owner views index & creates employee linked to user_id
        $this->actingAs($owner)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Data Karyawan')
            ->assertSee('Budi Santoso');

        $this->actingAs($owner)
            ->get(route('employees.create'))
            ->assertOk()
            ->assertSee('Tambah Data Karyawan');

        $this->actingAs($owner)
            ->post(route('employees.store'), [
                'name' => 'Siti Rahma',
                'phone' => '081234567899',
                'address' => 'Jl. Asia Afrika No. 15, Bandung',
                'status' => 'aktif',
                'user_id' => $unlinkedKaryawanUser->id,
            ])
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $siti = Employee::where('name', 'Siti Rahma')->firstOrFail();
        $this->assertSame($unlinkedKaryawanUser->id, $siti->user_id);

        // Assign an event and verify detail view shows assigned event
        $event = Event::create([
            'event_name' => 'Festival Kuliner Senayan',
            'event_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'location' => 'Parkir Timur Senayan',
            'status' => 'berlangsung',
        ]);
        EventAssignment::create([
            'event_id' => $event->id,
            'employee_id' => $siti->id,
        ]);

        $this->actingAs($admin)
            ->get(route('employees.show', $siti))
            ->assertOk()
            ->assertSee('Detail Karyawan: Siti Rahma')
            ->assertSee('Festival Kuliner Senayan')
            ->assertSee('20 Nov 2026 s/d 22 Nov 2026');

        // Admin searches & updates employee
        $this->actingAs($admin)
            ->get(route('employees.index', ['q' => 'Siti']))
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->put(route('employees.update', $siti), [
                'name' => 'Siti Rahmawati',
                'phone' => '081234567800',
                'address' => 'Jl. Braga No. 88, Bandung',
                'status' => 'nonaktif',
                'user_id' => $unlinkedKaryawanUser->id,
            ])
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $siti->refresh();
        $this->assertSame('Siti Rahmawati', $siti->name);
        $this->assertSame('nonaktif', $siti->status);

        // Delete employee without sales/borrowings
        $this->actingAs($admin)
            ->delete(route('employees.destroy', $siti))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('employees', ['id' => $siti->id]);
    }

    public function test_employee_validation_enforces_srs_rules(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $existingLinkedUser = User::where('role', 'karyawan')->firstOrFail();

        $this->actingAs($owner)
            ->from(route('employees.create'))
            ->post(route('employees.store'), [
                'name' => 'Ahmad 123!',
                'phone' => '08123',
                'address' => '',
                'status' => 'invalid',
                'user_id' => $owner->id,
            ])
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors(['name', 'phone', 'address', 'status', 'user_id']);

        // Cannot link a user_id already linked to another employee
        $this->actingAs($owner)
            ->from(route('employees.create'))
            ->post(route('employees.store'), [
                'name' => 'Dewi Lestari',
                'phone' => '081234567891',
                'address' => 'Jl. Dago No. 1',
                'status' => 'aktif',
                'user_id' => $existingLinkedUser->id,
            ])
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors(['user_id']);
    }

    public function test_employee_with_sales_history_cannot_be_deleted(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $employee = Employee::firstOrFail();

        $event = Event::create([
            'event_name' => 'Bazar Braga',
            'event_date' => '2026-12-10',
            'location' => 'Braga',
            'status' => 'berlangsung',
        ]);

        Sale::create([
            'event_id' => $event->id,
            'employee_id' => $employee->id,
            'sale_date' => '2026-12-10 12:00:00',
            'total_revenue' => 50000,
        ]);

        $this->actingAs($admin)
            ->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }
}
