<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Membuka form login/register
    public function showLogin() { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }

    // Logika Registrasi Pegawai (Wajib Menggunakan Transaction)
    public function register(Request $request)
    {
        $request->validate([
            'nomor_pegawai' => 'required|string|unique:users,nomor_pegawai',
            'name'          => 'required|string|max:255',
            'jabatan'       => 'required|string|max:255',
            'password'      => 'required|string|min:6|confirmed',
        ]);

        // Inisiasi Database Transaction
        DB::beginTransaction();

        try {
            // 1. Insert ke tabel users
            $user = User::create([
                'nomor_pegawai' => $request->nomor_pegawai,
                'name'          => $request->name,
                'jabatan'       => $request->jabatan,
                'password'      => Hash::make($request->password),
            ]);

            // 2. Ambil ID master role untuk 'pegawai'
            $role = Role::where('name', 'pegawai')->first();
            
            if (!$role) {
                throw new \Exception("Master data role 'pegawai' tidak ditemukan.");
            }

            // 3. Attach relasi ke tabel pivot (role_user)
            $user->roles()->attach($role->id);

            // Jika semua operasi sukses, simpan permanen ke database
            DB::commit();

            return redirect()->route('login')->with('success', 'Registrasi berhasil. Silakan masuk.');

        } catch (\Exception $e) {
            // Batalkan semua query jika salah satu proses di atas gagal
            DB::rollBack();

            return back()->withErrors(['system_error' => 'Gagal mendaftarkan akun: ' . $e->getMessage()])->withInput();
        }
    }

    // Logika Otentikasi Login (Menggunakan nomor_pegawai)
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'nomor_pegawai' => 'required|string',
            'password'      => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Redirect berdasarkan level otoritas (Role)
            if (Auth::user()->hasRole('admin')) {
                return redirect()->intended('admin/dashboard');
            }
            
            return redirect()->intended('pegawai/dashboard');
        }

        throw ValidationException::withMessages([
            'nomor_pegawai' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
        ]);
    }

    // Logika Keluar Aplikasi
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Logika Masuk sebagai Pegawai (Impersonate)
    public function impersonate($id)
    {
        $admin = Auth::user();
        $pegawai = User::findOrFail($id);

        if ($admin->canImpersonate() && $pegawai->canBeImpersonated()) {
            app(\Lab404\Impersonate\Services\ImpersonateManager::class)->take($admin, $pegawai);
            return redirect()->route('pegawai.dashboard')->with('success', 'Berhasil impersonate ' . $pegawai->name);
        }

        return back()->withErrors(['msg' => 'Tidak dapat melakukan impersonate pada pengguna ini.']);
    }

    // Logika Keluar dari Impersonate
    public function leaveImpersonate()
    {
        $manager = app(\Lab404\Impersonate\Services\ImpersonateManager::class);
        if ($manager->isImpersonating()) {
            $manager->leave();
            return redirect()->route('admin.pegawai.index')->with('success', 'Berhasil kembali ke akun Admin.');
        }

        return back();
    }
}