<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Models\Role;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AttendanceController extends Controller
{
    /**
     * Menampilkan Dashboard Pegawai beserta Riwayat Absensi Terkini
     */
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        
        // Ambil data absensi hari ini jika sudah ada
        $attendanceToday = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        // Ambil riwayat absensi pegawai (7 data terakhir)
        $history = Attendance::where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->take(7)
            ->get();

        return view('pegawai.dashboard', compact('attendanceToday', 'history'));
    }

    /**
     * Memproses Operasi Absen Masuk & Keluar (Sisi Pegawai)
     */
    public function store(Request $request)
    {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'type'      => 'required|in:in,out',
        ]);

        // Validasi spasial ketat dari manipulasi form client-side
        if (empty($request->latitude) || empty($request->longitude) || $request->latitude == 0) {
            return back()->withErrors(['msg' => 'Gagal mencatat absen. Koordinat GPS ilegal atau tidak terdeteksi oleh sistem server.']);
        }

        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        $now = Carbon::now(); 
        $currentTime = $now->format('H:i');

        DB::beginTransaction();

        try {
            if ($request->type === 'in') {
                // 1. Validasi redundansi absen masuk hari ini
                $exists = Attendance::where('user_id', $user->id)->where('date', $today)->exists();
                if ($exists) {
                    return back()->withErrors(['msg' => 'Anda sudah melakukan absen masuk hari ini.']);
                }

                // 2. Klasifikasi Status Berdasarkan Regulasi Batas Jam 08:00 Pagi
                $status = $currentTime > '08:00' ? 'late' : 'present';

                Attendance::create([
                    'user_id'      => $user->id,
                    'date'         => $today,
                    'clock_in'     => $now->toTimeString(),
                    'latitude_in'  => $request->latitude,
                    'longitude_in' => $request->longitude,
                    'status'       => $status,
                ]);

                $message = 'Absen masuk berhasil dicatat. Status: ' . ($status === 'late' ? 'Terlambat' : 'Tepat Waktu');
            } else {
                // 3. Proses Validasi Absen Keluar (Clock-Out)
                $attendance = Attendance::where('user_id', $user->id)->where('date', $today)->first();
                
                if (!$attendance) {
                    return back()->withErrors(['msg' => 'Absen keluar gagal. Anda belum melakukan absen masuk hari ini.']);
                }

                if ($attendance->clock_out !== null) {
                    return back()->withErrors(['msg' => 'Anda sudah melakukan absen keluar hari ini.']);
                }

                // 4. Validasi Regulasi Batas Jam Pulang Kantor Jam 17:00 Sore
                if ($currentTime < '17:00') {
                    return back()->withErrors(['msg' => 'Gagal mencatat absen. Belum memasuki waktu pulang (17:00 WIB).']);
                }

                $attendance->update([
                    'clock_out'     => $now->toTimeString(),
                    'latitude_out'  => $request->latitude,
                    'longitude_out' => $request->longitude,
                ]);

                $message = 'Absen keluar berhasil dicatat. Selamat beristirahat.';
            }

            DB::commit();
            return back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
        }
    }

    /**
     * Menampilkan Dasbor Analitikal Log Presensi Komprehensif (Sisi Admin)
     */
    public function adminIndex(Request $request)
    {
        $filter = $request->get('filter', '7_days');
        $now = Carbon::now();

        switch ($filter) {
            case 'today':
                $startDate = $now->toDateString();
                $daysCount = 1;
                break;
            case '30_days':
                $startDate = $now->subDays(29)->toDateString();
                $daysCount = 30;
                break;
            case '7_days':
            default:
                $startDate = $now->subDays(6)->toDateString();
                $daysCount = 7;
                break;
        }

        $now = Carbon::now();

        // 1. Ambil Data Transaksional Utama untuk Tabel Log
        $attendances = Attendance::with('user')
            ->orderBy('date', 'desc')
            ->orderBy('clock_in', 'desc')
            ->paginate(15);

        // 2. QUERY GRAFIK 1: Agregasi Tren Kuantitatif
        $chartData = Attendance::select('date', 'status', DB::raw('count(*) as total'))
            ->where('date', '>=', $startDate)
            ->groupBy('date', 'status')
            ->orderBy('date', 'asc')
            ->get();

        $labels = [];
        $presentData = [];
        $lateData = [];

        for ($i = $daysCount - 1; $i >= 0; $i--) {
            $dateStr = $now->copy()->subDays($i)->toDateString();
            $labels[] = ($filter === 'today') ? 'Hari Ini' : Carbon::parse($dateStr)->locale('id')->translatedFormat('d M');
            $presentData[$dateStr] = 0;
            $lateData[$dateStr] = 0;
        }

        foreach ($chartData as $data) {
            if (isset($presentData[$data->date])) {
                if ($data->status === 'present') $presentData[$data->date] = $data->total;
                if ($data->status === 'late') $lateData[$data->date] = $data->total;
            }
        }

        $chartLabels = $labels;
        $chartPresent = array_values($presentData);
        $chartLate = array_values($lateData);

        // 3. QUERY GRAFIK 2: Pemetaan Spasial Sebaran Titik Waktu Masuk & Pulang Individual
        $scatterRaw = Attendance::with('user')
            ->where('date', '>=', $startDate)
            ->orderBy('date', 'desc')
            ->get();

        $signInDots = [];
        $signOutDots = [];
        $registeredIds = []; // Mendaftarkan ID unik ke sumbu Y kategori Chart.js

        foreach ($scatterRaw as $item) {
            $idPegawai = $item->user->nomor_pegawai;
            
            if (!in_array($idPegawai, $registeredIds)) {
                $registeredIds[] = $idPegawai;
            }

            // Parsing Koordinat Titik Clock-In
            if ($item->clock_in) {
                $timePartsIn = explode(':', $item->clock_in);
                $decimalIn = intval($timePartsIn[0]) + (intval($timePartsIn[1]) / 60);
                
                $signInDots[] = [
                    'x' => round($decimalIn, 2),
                    'y' => $idPegawai,
                    'label' => $item->user->name . ' (' . Carbon::parse($item->date)->format('d/m') . ')'
                ];
            }

            // Parsing Koordinat Titik Clock-Out
            if ($item->clock_out) {
                $timePartsOut = explode(':', $item->clock_out);
                $decimalOut = intval($timePartsOut[0]) + (intval($timePartsOut[1]) / 60);
                
                $signOutDots[] = [
                    'x' => round($decimalOut, 2),
                    'y' => $idPegawai,
                    'label' => $item->user->name . ' (' . Carbon::parse($item->date)->format('d/m') . ')'
                ];
            }
        }

        // Jika data kosong, berikan array kosong terstruktur agar javascript tidak crash
        sort($registeredIds);

        return view('admin.dashboard', compact(
            'attendances', 
            'filter',
            'chartLabels', 'chartPresent', 'chartLate',
            'signInDots', 'signOutDots',
            'registeredIds'
        ));
    }

    /**
     * Menghapus Record Log Presensi Tertentu (Disesuaikan dengan Route Naming)
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $attendance = Attendance::findOrFail($id);
            $attendance->delete();

            DB::commit();
            return back()->with('success', 'Log presensi berhasil dihapus secara permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Gagal menghapus log presensi: ' . $e->getMessage()]);
        }
    }

    // =========================================================================
    // MODUL CRUD MANAJEMEN DATA KEPEGAWAIAN (ADMIN ROLE)
    // =========================================================================

    /**
     * Menampilkan Representasi Data Master Pegawai
     */
    public function pegawaiIndex()
    {
        $pegawai = User::whereHas('roles', function($query) {
            $query->where('name', 'pegawai');
        })->orderBy('name', 'asc')->paginate(10);

        return view('admin.pegawai.index', compact('pegawai'));
    }

    /**
     * Memproses Insersi Akun Entitas Pegawai Baru
     */
    public function pegawaiStore(Request $request)
    {
        $request->validate([
            'nomor_pegawai' => 'required|string|unique:users,nomor_pegawai',
            'name'          => 'required|string|max:255',
            'jabatan'       => 'required|string|max:255',
            'password'      => 'required|string|min:6',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'nomor_pegawai' => $request->nomor_pegawai,
                'name'          => $request->name,
                'jabatan'       => $request->jabatan,
                'password'      => Hash::make($request->password),
            ]);

            $role = Role::where('name', 'pegawai')->first();
            $user->roles()->attach($role->id);

            DB::commit();
            return back()->with('success', 'Akun pegawai baru berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Gagal membuat akun: ' . $e->getMessage()]);
        }
    }

    /**
     * Memproses Mutasi/Pembaruan Atribut Data Pegawai
     */
    public function pegawaiUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nomor_pegawai' => 'required|string|unique:users,nomor_pegawai,' . $user->id,
            'name'          => 'required|string|max:255',
            'jabatan'       => 'required|string|max:255',
            'password'      => 'nullable|string|min:6',
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'nomor_pegawai' => $request->nomor_pegawai,
                'name'          => $request->name,
                'jabatan'       => $request->jabatan,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            DB::commit();
            return back()->with('success', 'Data pegawai berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Gagal memperbarui data: ' . $e->getMessage()]);
        }
    }

    /**
     * Menghapus Akun Pegawai Beserta Seluruh Cascade Rekaman Log
     */
    public function pegawaiDestroy($id)
    {
        DB::beginTransaction();
        try {
            $user = User::findOrFail($id);
            
            $user->roles()->detach();
            $user->delete();

            DB::commit();
            return back()->with('success', 'Akun pegawai dan seluruh riwayat absensinya berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Gagal menghapus akun: ' . $e->getMessage()]);
        }
    }
}