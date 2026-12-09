<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view (Master only).
     */
    public function create(): View
    {
        $users = User::orderBy('id')->get();

        return view('auth.register', compact('users'));
    }

    /**
     * Handle an incoming registration request (Master only).
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:50', 'unique:users,nik'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role_id' => ['required', 'integer'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role_id.required' => 'Jabatan wajib dipilih.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'nik' => trim($validated['nik']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
        ]);

        event(new Registered($user));

        return redirect()
            ->route('register')
            ->with('success', "User {$user->name} (NIK: {$user->nik}) berhasil didaftarkan!");
    }

    /**
     * Delete a non-master user (Master only).
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->isMaster()) {
            return redirect()
                ->route('register')
                ->with('error', 'Akun Master tidak dapat dihapus.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('register')
            ->with('success', "User {$name} berhasil dihapus.");
    }
}
