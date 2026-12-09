<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_events(): void
    {
        $this->get(route('events.index'))->assertRedirect(route('login'));
        $this->get(route('events.create'))->assertRedirect(route('login'));
    }

    public function test_owner_and_admin_can_crud_events_and_assign_multiple_employees(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $budi = Employee::firstOrFail();
        $siti = Employee::create([
            'name' => 'Siti Rahma',
            'phone' => '081234567899',
            'address' => 'Jl. Braga No. 10, Bandung',
            'status' => 'aktif',
        ]);

        // Owner views create form and stores event with 2 employees
        $this->actingAs($owner)
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('Tambah Data Event')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Rahma');

        $this->actingAs($owner)
            ->post(route('events.store'), [
                'event_name' => 'Festival Kuliner Nusantara Senayan',
                'event_date' => '2026-11-20',
                'end_date' => '2026-11-22',
                'location' => 'Booth B-14, Parkir Timur Senayan',
                'description' => 'Event tahunan dimsum',
                'status' => 'berlangsung',
                'employee_ids' => [$budi->id, $siti->id],
            ])
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('success');

        $event = Event::where('event_name', 'Festival Kuliner Nusantara Senayan')->firstOrFail();
        $this->assertCount(2, $event->employees);

        // Index displays single-column date range & search filter works
        $this->actingAs($admin)
            ->get(route('events.index', ['q' => 'Senayan']))
            ->assertOk()
            ->assertSee('Festival Kuliner Nusantara Senayan')
            ->assertSee('20 Nov 2026 s/d 22 Nov 2026');

        // Detail shows assigned employees without fake task role column
        $this->actingAs($admin)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Rahma')
            ->assertSee('Ringkasan Penjualan Event');

        // Admin edits event and updates assignments to only Siti
        $this->actingAs($admin)
            ->put(route('events.update', $event), [
                'event_name' => 'Festival Kuliner Senayan Revised',
                'event_date' => '2026-11-21',
                'end_date' => '',
                'location' => 'Hall A Senayan',
                'description' => '',
                'status' => 'selesai',
                'employee_ids' => [$siti->id],
            ])
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame('Festival Kuliner Senayan Revised', $event->event_name);
        $this->assertNull($event->end_date);
        $this->assertCount(1, $event->employees);
        $this->assertSame($siti->id, $event->employees->first()->id);

        // Delete event without sales/borrowings
        $this->actingAs($owner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_dashboard_displays_live_event_summary_counts(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        Event::create([
            'event_name' => 'Festival Dimsum Jakarta',
            'event_date' => '2026-12-12',
            'location' => 'Senayan',
            'status' => 'berlangsung',
        ]);

        Event::create([
            'event_name' => 'Bazar Kuliner Selesai',
            'event_date' => '2026-12-01',
            'location' => 'Dago',
            'status' => 'selesai',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 Event')
            ->assertSee('1 Selesai / 1 Berlangsung')
            ->assertSee('Festival Dimsum Jakarta');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 Event')
            ->assertSee('1 Event aktif / terjadwal');
    }

    public function test_event_validation_enforces_srs_rules(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();

        $this->actingAs($owner)
            ->from(route('events.create'))
            ->post(route('events.store'), [
                'event_name' => '',
                'event_date' => '2026-11-22',
                'end_date' => '2026-11-20',
                'location' => '',
                'description' => str_repeat('a', 501),
                'status' => 'tidak-valid',
                'employee_ids' => [99999],
            ])
            ->assertRedirect(route('events.create'))
            ->assertSessionHasErrors([
                'event_name',
                'end_date',
                'location',
                'description',
                'status',
                'employee_ids.0',
            ]);
    }

    public function test_karyawan_can_only_view_assigned_events_and_cannot_mutate(): void
    {
        $this->seed(UserSeeder::class);
        $karyawanUser = User::where('role', 'karyawan')->firstOrFail();
        $budi = $karyawanUser->employee;

        $assignedEvent = Event::create([
            'event_name' => 'Bazar Dago CFD',
            'event_date' => '2026-12-14',
            'end_date' => '2026-12-15',
            'location' => 'Jl. Ir. H. Juanda',
            'status' => 'berlangsung',
        ]);

        $unassignedEvent = Event::create([
            'event_name' => 'Bazar Khusus Lainnya',
            'event_date' => '2026-12-20',
            'location' => 'Braga',
            'status' => 'terjadwal',
        ]);

        EventAssignment::create([
            'event_id' => $assignedEvent->id,
            'employee_id' => $budi->id,
        ]);

        // Karyawan sees only assigned event in index
        $this->actingAs($karyawanUser)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Daftar Event Saya')
            ->assertSee('Bazar Dago CFD')
            ->assertDontSee('Bazar Khusus Lainnya');

        // Karyawan can view detail of assigned event
        $this->actingAs($karyawanUser)
            ->get(route('events.show', $assignedEvent))
            ->assertOk()
            ->assertSee('Bazar Dago CFD')
            ->assertSee('Budi Santoso')
            ->assertSee('Saya');

        // Karyawan is blocked from viewing unassigned event or mutating any event
        $this->actingAs($karyawanUser)
            ->get(route('events.show', $unassignedEvent))
            ->assertForbidden();

        $this->actingAs($karyawanUser)
            ->get(route('events.create'))
            ->assertForbidden();

        $this->actingAs($karyawanUser)
            ->post(route('events.store'), [])
            ->assertForbidden();

        $this->actingAs($karyawanUser)
            ->get(route('events.edit', $assignedEvent))
            ->assertForbidden();

        $this->actingAs($karyawanUser)
            ->delete(route('events.destroy', $assignedEvent))
            ->assertForbidden();
    }

    public function test_event_with_sales_cannot_be_deleted(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $budi = Employee::firstOrFail();

        $event = Event::create([
            'event_name' => 'Festival Gasibu',
            'event_date' => '2026-12-10',
            'location' => 'Lapangan Gasibu',
            'status' => 'berlangsung',
        ]);

        Sale::create([
            'event_id' => $event->id,
            'employee_id' => $budi->id,
            'sale_date' => '2026-12-10 15:00:00',
            'total_revenue' => 120000,
        ]);

        $this->actingAs($admin)
            ->delete(route('events.destroy', $event))
            ->assertRedirect(route('events.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }
}
