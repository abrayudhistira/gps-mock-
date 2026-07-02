@extends('layouts.auth')

@section('title', 'Pendaftaran')

@section('content')
    <div class="mb-8">
        <h2 class="text-xl font-semibold tracking-tight text-[#09090B]">Pendaftaran Pegawai</h2>
        <p class="text-xs text-[#71717A] mt-1">Isi data identitas resmi Anda untuk membuat akun baru.</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-xs text-red-600">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ url('/register') }}" method="POST" class="space-y-4">
        @csrf
        
        <div>
            <label for="name" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Nama Lengkap</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Nama lengkap tanpa gelar">
        </div>

        <div>
            <label for="nomor_pegawai" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Nomor Pegawai</label>
            <input type="text" name="nomor_pegawai" id="nomor_pegawai" value="{{ old('nomor_pegawai') }}" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Contoh: KPT-202601">
        </div>

        <div>
            <label for="jabatan" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Jabatan / Divisi</label>
            <input type="text" name="jabatan" id="jabatan" value="{{ old('jabatan') }}" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Contoh: Software Engineer, HR Staff">
        </div>

        <div>
            <label for="password" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Kata Sandi</label>
            <input type="password" name="password" id="password" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Minimal 6 karakter">
        </div>

        <div>
            <label for="password_confirmation" class="block text-[11px] uppercase tracking-wider font-medium text-[#71717A] mb-1.5">Konfirmasi Kata Sandi</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required
                class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-2 text-sm text-[#09090B] placeholder-[#A1A1AA] focus:outline-none focus:bg-white focus:border-[#09090B] transition-colors duration-200"
                placeholder="Ulangi kata sandi">
        </div>

        <div class="pt-3">
            <button type="submit" 
                class="w-full bg-[#09090B] text-white text-xs font-medium uppercase tracking-widest py-3 rounded hover:bg-[#27272A] active:scale-[0.99] transition-all duration-150">
                Daftar Sekarang
            </button>
        </div>
    </form>

    <div class="mt-6 text-center">
        <p class="text-xs text-[#71717A]">
            Sudah memiliki akun? 
            <a href="{{ route('login') }}" class="text-[#09090B] font-medium underline underline-offset-4 hover:text-[#27272A]">Masuk sistem</a>
        </p>
    </div>
@endsection