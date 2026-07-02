<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pegawai — Presensi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.5/dist/leaflet.css"
          integrity="sha256-sA+1c5gA8YYtLwV4tU52+N5v1t7P2wouijM3Nj4wzQo="
          crossorigin=""/>
</head>
<body class="bg-[#FAFAFA] font-sans antialiased text-[#09090B]">

    @if(app(\Lab404\Impersonate\Services\ImpersonateManager::class)->isImpersonating())
        <div class="bg-[#09090B] px-4 py-3 text-center flex justify-center items-center gap-4">
            <span class="text-white text-xs font-medium tracking-wide">Menyimulasikan sesi sebagai: <span class="font-bold">{{ Auth::user()->name }}</span></span>
            <a href="{{ route('impersonate.leave') }}" class="bg-white text-[#09090B] px-3 py-1 text-[10px] font-bold uppercase tracking-widest rounded hover:bg-[#F4F4F5] transition-colors">Keluar Impersonate</a>
        </div>
    @endif

    <nav class="bg-white border-b border-[#E4E4E7] px-6 py-4 flex justify-between items-center">
        <div>
            <span class="text-xs tracking-[0.2em] uppercase font-light text-[#71717A]">Dashboard // {{ Auth::user()->jabatan }}</span>
            <h1 class="text-sm font-medium text-[#09090B] mt-0.5">{{ Auth::user()->name }}</h1>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-xs text-[#71717A] hover:text-[#09090B] underline underline-offset-4 transition-colors">Keluar</button>
        </form>
    </nav>

    <main class="max-w-2xl mx-auto px-4 py-12">
        
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded text-xs text-emerald-700">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="text-center mb-10">
            <p class="text-xs uppercase tracking-widest text-[#71717A] font-medium">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</p>
            <div id="live-clock" class="text-5xl font-bold tracking-tighter mt-2 text-[#09090B]">00:00:00</div>
        </div>

        <div class="bg-white border border-[#E4E4E7] rounded-lg p-5 mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#09090B]">Peta Presensi</h3>
                    <p class="text-[11px] text-[#71717A] mt-1">Geser pin pada peta jika lokasi tidak akurat. Koordinat akan tersimpan berdasarkan letak marker terakhir.</p>
                </div>
                <button type="button" onclick="requestCurrentLocation()" class="text-xs uppercase tracking-widest text-[#09090B] bg-[#F4F4F5] px-4 py-2 rounded border border-[#E4E4E7] hover:bg-white transition-colors">
                    Perbarui Lokasi
                </button>
            </div>

            <div id="attendance-map" class="w-full h-[320px] rounded-xl overflow-hidden border border-[#E4E4E7] mb-4"></div>

            <div class="bg-[#F8FAFC] border border-[#E4E4E7] rounded-lg px-4 py-3 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs text-[#71717A]">
                <div>
                    <div class="font-medium text-[#09090B]">Status Geolokasi</div>
                    <div id="gps-status" class="mt-1">Sedang mengunci koordinat GPS...</div>
                </div>
                <div class="font-mono text-[#0F172A] text-[11px] bg-white border border-[#E4E4E7] px-3 py-2 rounded hidden" id="coordinates-display">-- , --</div>
            </div>
        </div>

        <div class="bg-white border border-[#E4E4E7] rounded-lg p-8 text-center">
            <form action="{{ route('pegawai.attendance') }}" method="POST" id="attendance-form">
                @csrf
                <input type="hidden" name="latitude" id="lat-field">
                <input type="hidden" name="longitude" id="lon-field">
                <input type="hidden" name="type" id="type-field">

                @if(!$attendanceToday)
                    <p class="text-xs text-[#71717A] mb-4">Anda belum mencatat kehadiran hari ini.</p>
                    <button type="button" onclick="submitAttendance('in')" id="btn-submit" disabled
                        class="w-full bg-[#09090B] text-white text-xs font-medium uppercase tracking-widest py-4 rounded disabled:opacity-50 transition-all duration-150">
                        Ambil Absen Masuk (Clock In)
                    </button>
                @elseif($attendanceToday && is_null($attendanceToday->clock_out))
                    <p class="text-xs text-[#71717A] mb-4">Absen Masuk dicatat pukul: <span class="font-mono text-[#09090B]">{{ $attendanceToday->clock_in }}</span></p>
                    <button type="button" onclick="submitAttendance('out')" id="btn-submit" disabled
                        class="w-full bg-white border border-[#09090B] text-[#09090B] text-xs font-medium uppercase tracking-widest py-4 rounded disabled:opacity-50 transition-all duration-150 hover:bg-[#F4F4F5]">
                        Catat Absen Keluar (Clock Out)
                    </button>
                @else
                    <div class="inline-flex items-center space-x-2 text-emerald-600 bg-emerald-50 border border-emerald-100 px-4 py-2 rounded text-xs font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Siklus kehadiran hari ini selesai.</span>
                    </div>
                @endif
            </form>
        </div>

    </main>

    <script>
        // 1. Fungsi Jam Bergerak (Real-time)
        setInterval(() => {
            const now = new Date();
            document.getElementById('live-clock').innerText = now.toTimeString().split(' ')[0];
        }, 1000);

        // 2. Fungsi Ambil Koordinat GPS Saat Halaman Dimuat (Initial Load)
        document.addEventListener("DOMContentLoaded", function() {
            requestCurrentLocation(false); // Ambil lokasi tanpa submit form
        });

        // 3. Fungsi Inti Rekonsiliasi & Validasi Lokasi GPS
        function requestCurrentLocation(shouldSubmit = false, type = null) {
            const gpsIndicator = document.getElementById('gps-indicator');
            const gpsStatus = document.getElementById('gps-status');
            const coordBadge = document.getElementById('coordinates-display');
            const btnSubmit = document.getElementById('btn-submit');

            if (!navigator.geolocation) {
                alert("Browser Anda tidak mendukung fitur Geolokasi. Hubungi IT Administrator.");
                gpsStatus.innerText = "Browser tidak mendukung Geolokasi.";
                return;
            }

            // Mengatur opsi akurasi tinggi dan batas waktu respons (timeout)
            const geoOptions = {
                enableHighAccuracy: true,
                timeout: 7000, // Maksimal 7 detik untuk mengunci satelit GPS
                maximumAge: 0   // Wajib mengambil data lokasi terbaru (bukan cache)
            };

            gpsIndicator.className = "h-2 w-2 rounded-full bg-yellow-400 animate-pulse";
            gpsStatus.innerText = "Memverifikasi koordinat GPS terkini...";

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;

                    // Suntikkan nilai koordinat terbaru ke input hidden form
                    document.getElementById('lat-field').value = lat;
                    document.getElementById('lon-field').value = lon;

                    // Perbarui Komponen Visual UI
                    gpsIndicator.className = "h-2 w-2 rounded-full bg-emerald-500 animate-none";
                    gpsStatus.innerText = "Koordinat GPS terverifikasi dan aman.";
                    
                    coordBadge.innerText = `${lat.toFixed(6)}, ${lon.toFixed(6)}`;
                    coordBadge.classList.remove('hidden');

                    if (btnSubmit) btnSubmit.disabled = false;

                    // Jika dipanggil dari tombol absen, langsung eksekusi kirim form
                    if (shouldSubmit && type) {
                        document.getElementById('type-field').value = type;
                        document.getElementById('attendance-form').submit();
                    }
                },
                (error) => {
                    // Penanganan Error Berdasarkan Spesifikasi Geolocation API
                    let errorMsg = "Gagal mengambil lokasi.";
                    if (error.code === error.PERMISSION_DENIED) {
                        errorMsg = "Akses ditolak. Anda wajib mengizinkan izin lokasi pada browser untuk absen.";
                    } else if (error.code === error.POSITION_UNAVAILABLE) {
                        errorMsg = "Sinyal GPS tidak ditemukan atau posisi tidak tersedia.";
                    } else if (error.code === error.TIMEOUT) {
                        errorMsg = "Waktu pengambilan lokasi habis. Silakan coba lagi.";
                    }

                    // Kunci kembali tombol dan perbarui indikator error
                    gpsIndicator.className = "h-2 w-2 rounded-full bg-red-500 animate-none";
                    gpsStatus.innerText = errorMsg;
                    if (btnSubmit) btnSubmit.disabled = true;

                    // Tampilkan peringatan keras kepada pegawai jika menekan tombol absen saat GPS mati
                    if (shouldSubmit) {
                        alert(`🚨 Presensi Dibatalkan:\n${errorMsg}\n\nPastikan GPS perangkat aktif dan izin lokasi browser telah diizinkan.`);
                    }
                },
                geoOptions
            );
        }

        // 4. Interseptor Fungsi Tombol Utama
        function submitAttendance(type) {
            // Melakukan pengecekan ulang secara paksa sebelum form dikirim
            requestCurrentLocation(true, type);
        }
    </script>
</body>
</html>