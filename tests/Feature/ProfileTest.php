<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile_page(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), [])->assertRedirect(route('login'));
        $this->put(route('profile.password'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_roles_can_view_and_update_profile_information(): void
    {
        $this->seed(UserSeeder::class);

        $karyawan = User::where('role', 'karyawan')->firstOrFail();

        $this->actingAs($karyawan)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil Pengguna')
            ->assertSee('Data Kepegawaian Terhubung')
            ->assertSee('Budi Santoso');

        $this->actingAs($karyawan)
            ->put(route('profile.update'), [
                'name' => 'Budi Santoso Updated',
                'username' => 'budi123',
                'email' => 'budi.updated@jumbsum.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $karyawan->refresh();
        $this->assertSame('Budi Santoso Updated', $karyawan->name);
        $this->assertSame('budi123', $karyawan->username);
        $this->assertSame('budi.updated@jumbsum.com', $karyawan->email);
    }

    public function test_profile_update_validates_username_format_and_unique_email(): void
    {
        $this->seed(UserSeeder::class);

        $owner = User::where('role', 'owner')->firstOrFail();

        $this->actingAs($owner)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Owner JumbSum',
                'username' => 'Owner Invalid!',
                'email' => 'admin@jumbsum.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['username', 'email']);
    }

    public function test_user_can_change_password_when_current_password_is_valid(): void
    {
        $this->seed(UserSeeder::class);

        $admin = User::where('role', 'admin')->firstOrFail();

        // Wrong current password must fail
        $this->actingAs($admin)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'Salah@2026',
                'password' => 'Baru@2026',
                'password_confirmation' => 'Baru@2026',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['current_password']);

        // Weak password without symbol must fail
        $this->actingAs($admin)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'Jumbsum@2026',
                'password' => 'Baru2026',
                'password_confirmation' => 'Baru2026',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['password']);

        // Valid password change
        $this->actingAs($admin)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'Jumbsum@2026',
                'password' => 'Baru@2026',
                'password_confirmation' => 'Baru@2026',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('Baru@2026', $admin->password));
    }
}
