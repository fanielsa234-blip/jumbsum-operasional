<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile page.
     */
    public function edit(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $employee = $user->employee;

        return view('profile.edit', compact('user', 'employee'));
    }

    /**
     * Update the authenticated user's basic profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->filled('username')) {
            $request->merge([
                'username' => Str::lower(trim((string) $request->input('username'))),
            ]);
        }

        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'username' => [
                    'nullable',
                    'string',
                    'max:50',
                    'regex:/^[a-z0-9]+$/',
                    Rule::unique('users', 'username')->ignore($user->id),
                ],
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
            ],
            [
                'name.required' => 'Nama lengkap wajib diisi.',
                'name.max' => 'Nama lengkap maksimal 100 karakter.',
                'username.regex' => 'Username hanya boleh berisi huruf kecil dan angka tanpa spasi.',
                'username.unique' => 'Username tersebut sudah digunakan akun lain.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            ]
        );

        $user->update([
            'name' => trim($validated['name']),
            'username' => $validated['username'] ?: null,
            'email' => Str::lower(trim($validated['email'])),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profil akun berhasil diperbarui.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate(
            [
                'current_password' => ['required', 'string', 'current_password'],
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'regex:/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/',
                    'confirmed',
                ],
            ],
            [
                'current_password.required' => 'Kata sandi saat ini wajib diisi.',
                'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
                'password.regex' => 'Kata sandi baru harus kombinasi huruf, angka, dan karakter khusus.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]
        );

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
