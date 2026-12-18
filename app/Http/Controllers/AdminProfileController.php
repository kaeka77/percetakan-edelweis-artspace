<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile', ['admin' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $userId = $request->user()->getKey();
        $input = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'current_password' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Isi nama admin.',
            'email.required' => 'Isi email login.',
            'email.email' => 'Gunakan alamat email yang valid.',
            'email.unique' => 'Email ini sudah digunakan.',
        ]);

        try {
            $admin = DB::transaction(function () use ($userId, $input) {
                $admin = User::query()->lockForUpdate()->findOrFail($userId);
                if ($admin->email !== $input['email']) {
                    $this->verifyCurrentPassword($admin, $input['current_password'] ?? null);
                    $admin->email_verified_at = null;
                }

                $admin->fill(['name' => $input['name'], 'email' => $input['email']])->save();

                return $admin;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah digunakan.']);
        }

        Auth::setUser($admin);

        return redirect()->route('admin.profile')->with('notice', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'current_password' => 'required|string|max:255',
            'password' => [
                'bail', 'required', 'string', 'min:12', 'confirmed', 'different:current_password',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Kata sandi terlalu panjang atau mengandung karakter yang tidak didukung.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Isi kata sandi saat ini.',
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum cocok.',
            'password.different' => 'Gunakan kata sandi baru yang berbeda.',
        ]);

        $userId = $request->user()->getKey();
        $admin = DB::transaction(function () use ($userId, $input) {
            $admin = User::query()->lockForUpdate()->findOrFail($userId);
            $this->verifyCurrentPassword($admin, $input['current_password']);
            $admin->password = Hash::make($input['password']);
            $admin->setRememberToken(null);
            $admin->save();

            return $admin;
        });

        Auth::setUser($admin);
        $request->session()->regenerate(true);

        return redirect()->route('admin.profile')->with('notice', 'Kata sandi berhasil diperbarui.');
    }

    private function verifyCurrentPassword(User $admin, #[\SensitiveParameter] ?string $password): void
    {
        if ($password === null || ! Hash::check($password, $admin->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => 'Masukkan kata sandi saat ini dengan benar.']);
        }
    }
}
