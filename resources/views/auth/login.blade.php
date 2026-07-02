@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mb-8">
        <h2 class="text-xl font-semibold tracking-tight text-[#09090B]">Selamat datang kembali</h2>
        <p class="text-xs text-[#71717A] mt-1">Silakan masukkan nomor pegawai dan kata sandi Anda.</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-xs text-red-600">
            {{ $errors->first() }}
        </div>
    @endif

    @if (session('success'))
        <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded text-xs text-emerald-600">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ url('/login') }}" method="POST" id="loginForm" class="space-y-5">
        @csrf
        
        <div>
            <label for="nomor_pegawai" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Nomor Pegawai</label>
            <input type="text" name="nomor_pegawai" id="nomor_pegawai" value="{{ old('nomor_pegawai') }}" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Contoh: KPT-202601">
        </div>

        <div>
            <div class="flex justify-between items-center mb-1.5">
                <label for="password" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A]">Kata Sandi</label>
            </div>
            <div class="relative">
                <input type="password" name="password" id="password" required
                    class="w-full bg-[#F4F4F5] border border-transparent rounded pl-3 pr-10 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                    placeholder="••••••••">
                <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm text-[#71717A] hover:text-[#09090B] focus:outline-none">
                    <svg id="eyeIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </</svg>
                </button>
            </div>
        </div>

        <div class="flex items-center">
            <input id="remember" name="remember" type="checkbox" 
                class="h-3.5 w-3.5 text-[#09090B] focus:ring-0 border-[#E4E4E7] rounded bg-[#F4F4F5] cursor-pointer">
            <label for="remember" class="ml-2 block text-xs text-[#71717A] cursor-pointer select-none">Ingat perangkat ini</label>
        </div>

        <div class="pt-2">
            <button type="submit" 
                class="w-full bg-[#09090B] text-white text-xs font-medium uppercase tracking-widest py-3 rounded hover:bg-[#27272A] active:scale-[0.99] transition-all duration-150">
                Masuk
            </button>
        </div>
    </form>

    <div class="mt-6 text-center">
        <p class="text-xs text-[#71717A]">
            Belum memiliki akun? 
            <a href="{{ route('register') }}" class="text-[#09090B] font-medium underline underline-offset-4 hover:text-[#27272A]">Daftar Pegawai</a>
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const togglePasswordBtn = document.getElementById('togglePassword');
            const eyeIcon = document.getElementById('eyeIcon');
            const rememberCheckbox = document.getElementById('remember');
            const nomorPegawaiInput = document.getElementById('nomor_pegawai');
            const loginForm = document.getElementById('loginForm');

            // =========================================================================
            // 1. LOGIKA OBSCURE / TOGGLE VIEW PASSWORD
            // =========================================================================
            togglePasswordBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                
                // Transformasi ikon SVG saat status obscure berubah
                if (isPassword) {
                    // Ikon Mata Dicoret (Hidden)
                    eyeIcon.innerHTML = `
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                    `;
                } else {
                    // Ikon Mata Biasa (Visible)
                    eyeIcon.innerHTML = `
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    `;
                }
            });

            // =========================================================================
            // 2. LOGIKA COOKIE MANAGEMENT (REMEMBER ME)
            // =========================================================================
            // Fungsi helper untuk mendapatkan nilai cookie
            function getCookie(name) {
                const value = `; ${document.cookie}`;
                const parts = value.split(`; ${name}=`);
                if (parts.length === 2) return parts.pop().split(';').shift();
                return null;
            }

            // Memeriksa keberadaan cookie saat halaman dimuat
            const savedNomorPegawai = getCookie('remember_nomor_pegawai');
            if (savedNomorPegawai) {
                nomorPegawaiInput.value = decodeURIComponent(savedNomorPegawai);
                rememberCheckbox.checked = true;
            }

            // Event handler saat formulir dikirimkan (Submit)
            loginForm.addEventListener('submit', function () {
                if (rememberCheckbox.checked) {
                    // Menyimpan cookie selama 30 hari (dalam satuan detik)
                    const maxAge = 30 * 24 * 60 * 60;
                    const value = encodeURIComponent(nomorPegawaiInput.value);
                    document.cookie = `remember_nomor_pegawai=${value}; max-age=${maxAge}; path=/; SameSite=Lax`;
                } else {
                    // Menghapus cookie dengan mengatur masa berlaku ke masa lalu (expired)
                    document.cookie = `remember_nomor_pegawai=; max-age=0; path=/; SameSite=Lax`;
                }
            });
        });
    </script>
@endsection