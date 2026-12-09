<?php

namespace Tests\Feature;

use App\Models\DailyWage;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('owner@jumbsum.com|127.0.0.1');
        RateLimiter::clear('owner|127.0.0.1');
    }

    public function test_home_redirects_guest_to_login_and_authenticated_user_to_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();

        $this->actingAs($owner)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_page_is_rendered_in_indonesian(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('css/jumbsum.css', false)
            ->assertSee('JumbSum')
            ->assertSee('Selamat Datang')
            ->assertSee('Username / Email')
            ->assertSee('Password')
            ->assertSee('Login');
    }

    public function test_login_validation_enforces_username_email_and_password_rules(): void
    {
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'login' => 'Owner Invalid',
                'password' => 'short',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login', 'password']);

        $this->from(route('login'))
            ->post(route('login.submit'), [
                'login' => 'bukan-email@',
                'password' => 'abcdefgh',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login', 'password']);
    }

    public function test_owner_admin_and_karyawan_can_login_and_view_role_dashboards(): void
    {
        $this->seed(UserSeeder::class);

        // Owner via email
        $this->post(route('login.submit'), [
            'login' => 'owner@jumbsum.com',
            'password' => 'Jumbsum@2026',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('OWNER - Dashboard')
            ->assertSee('Selamat Datang, Owner')
            ->assertSee('Pengelolaan Karyawan')
            ->assertSee('Grafik Penjualan')
            ->assertDontSee('Pengelolaan Akun & Hak Akses');

        $this->get(route('dashboard', ['period' => '7']))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));

        // Admin via username
        $this->post(route('login.submit'), [
            'login' => 'admin',
            'password' => 'Jumbsum@2026',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ADMIN - Dashboard')
            ->assertSee('Selamat Datang, Admin')
            ->assertSee('Tren Operasional Harian')
            ->assertSee('Pengelolaan Akun & Hak Akses');

        $this->post(route('logout'))->assertRedirect(route('login'));

        // Karyawan via username (before event assignment)
        $this->post(route('login.submit'), [
            'login' => 'karyawan1',
            'password' => 'Jumbsum@2026',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('KARYAWAN - Dashboard')
            ->assertSee('Selamat Datang, Karyawan')
            ->assertSee('Event Saya')
            ->assertSee('Informasi Upah')
            ->assertSee('Anda belum mendapatkan penugasan event saat ini.');
    }

    public function test_inactive_user_cannot_login_and_active_session_is_terminated_when_deactivated(): void
    {
        $this->seed(UserSeeder::class);
        $karyawan = User::where('role', 'karyawan')->firstOrFail();
        $karyawan->update(['is_active' => false]);

        $this->from(route('login'))
            ->post(route('login.submit'), [
                'login' => 'karyawan@jumbsum.com',
                'password' => 'Jumbsum@2026',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login']);

        $this->assertGuest();

        // Reactivate, log in, then deactivate mid-session
        $karyawan->update(['is_active' => true]);
        $this->actingAs($karyawan);
        $karyawan->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_consecutive_failed_attempts(): void
    {
        $this->seed(UserSeeder::class);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))
                ->post(route('login.submit'), [
                    'login' => 'owner@jumbsum.com',
                    'password' => 'Salah1234',
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['login']);
        }

        // 6th attempt even with valid credentials must be blocked for 15 minutes
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'login' => 'owner@jumbsum.com',
                'password' => 'Jumbsum@2026',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login']);

        $this->assertGuest();
    }

    public function test_role_middleware_blocks_unauthorized_role_with_403(): void
    {
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_test-admin-only', fn () => 'ok');

        $this->seed(UserSeeder::class);
        $karyawan = User::where('role', 'karyawan')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($karyawan)
            ->get('/_test-admin-only')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/_test-admin-only')
            ->assertOk();
    }

    public function test_karyawan_dashboard_only_shows_assigned_events_and_manual_wages(): void
    {
        $this->seed(UserSeeder::class);

        $owner = User::where('role', 'owner')->firstOrFail();
        $karyawan = User::where('role', 'karyawan')->firstOrFail();
        $employee = $karyawan->employee;

        $otherEmployee = Employee::create([
            'name' => 'Siti Aminah',
            'phone' => '081298765432',
            'address' => 'Jl. Asia Afrika No. 20',
            'status' => 'aktif',
        ]);

        $assignedEvent = Event::create([
            'event_name' => 'Bazar Dago Car Free Day',
            'event_date' => '2026-12-14',
            'end_date' => '2026-12-16',
            'location' => 'Jl. Ir. H. Juanda',
            'status' => 'terjadwal',
        ]);

        $unassignedEvent = Event::create([
            'event_name' => 'Event Rahasia Lain',
            'event_date' => '2026-12-15',
            'location' => 'Braga',
            'status' => 'terjadwal',
        ]);

        EventAssignment::create([
            'event_id' => $assignedEvent->id,
            'employee_id' => $employee->id,
        ]);

        EventAssignment::create([
            'event_id' => $unassignedEvent->id,
            'employee_id' => $otherEmployee->id,
        ]);

        DailyWage::create([
            'employee_id' => $employee->id,
            'recorded_by' => $owner->id,
            'work_date' => '2026-12-10',
            'wage_amount' => 150000,
            'description' => 'Upah harian Dago',
            'payment_status' => DailyWage::STATUS_UNPAID,
        ]);

        DailyWage::create([
            'employee_id' => $otherEmployee->id,
            'recorded_by' => $owner->id,
            'work_date' => '2026-12-11',
            'wage_amount' => 200000,
            'description' => 'Upah sudah dibayar',
            'payment_status' => DailyWage::STATUS_PAID,
        ]);

        $this->actingAs($karyawan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('css/jumbsum.css', false)
            ->assertSee('Bazar Dago Car Free Day')
            ->assertSee('14 Dec 2026 s/d 16 Dec 2026')
            ->assertDontSee('Event Rahasia Lain')
            ->assertSee('Rp 150.000')
            ->assertSee('Belum Dibayar');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Upah Belum Dibayar:')
            ->assertSee('Rp 150.000 (1 Karyawan)');
    }

    public function test_non_bcrypt_password_in_database_returns_validation_error_instead_of_server_error(): void
    {
        $this->seed(UserSeeder::class);

        DB::table('users')
            ->where('email', 'owner@jumbsum.com')
            ->update(['password' => 'Owner12345678']);

        $this->from(route('login'))
            ->post(route('login.submit'), [
                'login' => 'owner@jumbsum.com',
                'password' => 'Owner12345678',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login']);

        $this->assertGuest();
    }
}
