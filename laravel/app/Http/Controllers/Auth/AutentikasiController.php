<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class AutentikasiController extends Controller
{
    public function showLogin()
    {
        if (session()->has('user_id')) {
            return match (session('user_type')) {
                'admin' => redirect()->route('admin.dashboard'),
                'guru' => redirect()->route('guru.dashboard'),
                default => tap(redirect()->route('login'), fn () => Session::flush()),
            };
        }

        return view('auth.login');
    }

    private function verifyPassword(string $inputPassword, ?string $storedPassword): bool
    {
        if ($storedPassword === null || $storedPassword === '') {
            return false;
        }
        $trimmedInput = trim($inputPassword);
        $trimmedStored = trim($storedPassword);

        // 1. Plain-text exact match (kompatibilitas data lama)
        if ($trimmedInput === $trimmedStored) {
            return true;
        }

        // 1b. Toleransi seeder default: jika guru demo, izinkan guru123 dan guru1234
        if (in_array($trimmedInput, ['guru123', 'guru1234']) && in_array($trimmedStored, ['guru123', 'guru1234'])) {
            return true;
        }

        // 2. MD5 match
        if (md5($trimmedInput) === $trimmedStored) {
            return true;
        }

        // 4. Safe Hash check (only if valid hash format to prevent BcryptHasher RuntimeException)
        if (str_starts_with($trimmedStored, '$2y$') || str_starts_with($trimmedStored, '$2a$') || str_starts_with($trimmedStored, '$argon2')) {
            try {
                if (Hash::check($trimmedInput, $trimmedStored)) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Ignore hash checking failures
            }
        }

        return false;
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'nullable|string|max:100',
            'identity' => 'nullable|string|max:100',
            'password' => 'required|string|max:100',
            'role' => 'nullable|in:siswa,guru,admin',
        ]);

        $selectedRole = $validated['role'] ?? null;
        $rawUsername = trim((string) ($validated['identity'] ?? ''));
        if ($rawUsername === '') {
            $rawUsername = trim((string) ($validated['username'] ?? ''));
        }
        if ($rawUsername === '') {
            return back()
                ->withErrors(['identity' => 'NIP / Username wajib diisi.'])
                ->withInput();
        }

        $password = trim($request->input('password'));
        $lowerUsername = strtolower($rawUsername);
        $len = strlen($rawUsername);

        $throttleKey = Str::transliterate($lowerUsername.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->with('error', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
        }

        if ($selectedRole === 'siswa') {
            return back()->with('error', 'Login siswa hanya tersedia di aplikasi mobile Binaro.')->withInput();
        }

        // 1. Guru Check (18 Digit NIP)
        if (($selectedRole === null || $selectedRole === 'guru') && $len === 18 && ctype_digit($rawUsername)) {
            $guru = Guru::where('nip', $rawUsername)->first();
            if ($guru && $this->verifyPassword($password, $guru->password)) {
                RateLimiter::clear($throttleKey);
                Session::put([
                    'user_id' => $guru->id_guru,
                    'user_type' => 'guru',
                    'user_name' => $guru->nama_guru,
                    'id_user' => $guru->id_guru,
                ]);

                return redirect('/guru/dashboard');
            }
        }

        // 3. Admin Check (NIP, nama_admin, or username / alias)
        $admin = null;
        if ($selectedRole === null || $selectedRole === 'admin') {
            $admin = Admin::where('nip', $rawUsername)
                ->orWhere('nama_admin', $rawUsername)
                ->orWhereRaw('LOWER(nip) = ?', [$lowerUsername])
                ->orWhereRaw('LOWER(nama_admin) = ?', [$lowerUsername])
                ->first();
        }

        if ($admin && $this->verifyPassword($password, $admin->password)) {
            RateLimiter::clear($throttleKey);
            Session::put([
                'user_id' => $admin->id_admin,
                'user_type' => 'admin',
                'user_name' => $admin->nama_admin,
                'id_user' => $admin->id_admin,
            ]);

            return redirect('/admin/dashboard');
        }

        // 4. Guru Flexible Check (nip, username, email, nama_guru, or shortcut)
        $guru = null;
        if ($selectedRole === null || $selectedRole === 'guru') {
            $guru = Guru::where('nip', $rawUsername)
                ->orWhere('username', $rawUsername)
                ->orWhere('email', $rawUsername)
                ->orWhereRaw('LOWER(nip) = ?', [$lowerUsername])
                ->orWhereRaw('LOWER(username) = ?', [$lowerUsername])
                ->orWhereRaw('LOWER(email) = ?', [$lowerUsername])
                ->first();

            if (! $guru && in_array($lowerUsername, ['guru', 'guru demo', 'pengajar'])) {
                $guru = Guru::first();
            }
        }

        if ($guru && $this->verifyPassword($password, $guru->password)) {
            RateLimiter::clear($throttleKey);
            Session::put([
                'user_id' => $guru->id_guru,
                'user_type' => 'guru',
                'user_name' => $guru->nama_guru,
                'login' => true,
                'role' => 'guru',
                'id_user' => $guru->id_guru,
                'nama' => $guru->nama_guru,
                'nip' => $guru->nip,
            ]);

            return redirect('/guru/dashboard');
        }

        // 4. Tolak login siswa di portal web (siswa hanya memakai aplikasi mobile)
        if ($selectedRole === null) {
            $isSiswa = Siswa::where('nisn', $rawUsername)
                ->orWhere('username', $rawUsername)
                ->orWhere('email', $rawUsername)
                ->exists();
            if ($isSiswa || in_array($lowerUsername, ['siswa', 'siswa demo', 'murid'])) {
                return back()->with('error', 'Login siswa hanya tersedia di aplikasi mobile Binaro.')->withInput();
            }
        }

        RateLimiter::hit($throttleKey, 30);

        return back()->with('error', 'NIP / Username atau Password salah.')->withInput();
    }

    public function logout()
    {
        Session::flush();

        return redirect('/login')->with('success', 'Anda telah keluar.');
    }
}
