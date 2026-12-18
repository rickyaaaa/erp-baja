<?php

namespace App\Modules\Core\Http;

use App\Models\User;
use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Data\Store;
use App\Modules\Core\Demo\DemoDataset;
use App\Modules\Core\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login()
    {
        return view('auth.login', ['accounts' => config('retailops.demo_quick_login') ? DemoDataset::ACCOUNTS : []]);
    }

    public function attempt(Request $request)
    {
        $credentials = $request->validate(
            ['email' => ['required', 'string', 'email'], 'password' => ['required', 'string']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email belum benar, contoh: nama@toko.com.', 'password.required' => 'Password wajib diisi.'],
        );
        $credentials['email'] = mb_strtolower(trim($credentials['email']));
        $key = $credentials['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($key);
            Ledger::audit('gagal_login', null, null, $credentials['email']);
            throw ValidationException::withMessages(['email' => 'Email atau password salah. Periksa kembali lalu coba lagi.']);
        }
        if (! Auth::attempt($credentials + ['is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'Akun ini dinonaktifkan. Hubungi pemilik toko.']);
        }
        RateLimiter::clear($key);
        $this->recordLogin($request);

        return redirect()->intended(route('dashboard'));
    }

    public function demo(Request $request)
    {
        abort_unless(config('retailops.demo_quick_login'), 404);

        $emailsByRole = array_column(DemoDataset::ACCOUNTS, 'email', 'role');
        $role = $request->validate(['role' => ['required', 'string', Rule::in(array_keys($emailsByRole))]])['role'];
        $user = User::query()->where('email', $emailsByRole[$role])
            ->where('role', $role)
            ->where('is_active', true)
            ->where('must_change_password', false)
            ->first();

        if ($user === null) {
            return back()->withErrors(['demo' => 'Akun demo ini sedang tidak tersedia. Pilih peran lain.']);
        }

        Auth::login($user);
        $this->recordLogin($request);
        $request->session()->forget('url.intended');

        return redirect()->route('dashboard');
    }

    private function recordLogin(Request $request): void
    {
        $request->session()->regenerate();
        $request->user()->update(['last_login_at' => now(), 'last_login_ip' => $request->ip()]);
        Ledger::audit('login', null, null, 'Sesi aplikasi');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function switchBranch(Request $request)
    {
        abort_unless(BranchContext::canSwitch(), 403);
        $id = (int) $request->input('branch');
        session(['branch_id' => isset(Store::data()->branches[$id]) ? $id : null]);

        return back(fallback: route('dashboard'));
    }

    public function profile()
    {
        return view('auth.profile', ['account' => Store::data()->users[auth()->id()]]);
    }

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $user->update($request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)]]));
        Store::flush();

        return Reply::ok('Profil diperbarui.');
    }

    /** Ganti password sendiri. Password lama hanya diminta bila bukan penggantian wajib. */
    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $forced = $user->must_change_password;
        $in = $request->validate(['current_password' => $forced ? ['nullable'] : ['required', 'current_password'], 'password' => ['required', 'string', 'min:8', 'confirmed']]);
        if (password_verify($in['password'], $user->password)) {
            Ledger::fail('Password baru harus berbeda dari password sekarang.', 'password');
        }
        $user->update(['password' => $in['password'], 'must_change_password' => false]);
        $request->session()->regenerate();

        return Reply::ok('Password diganti.', $forced ? route('dashboard') : null);
    }
}
