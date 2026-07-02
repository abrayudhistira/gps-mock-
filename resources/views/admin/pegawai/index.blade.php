<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pegawai — Presensi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAFAFA] font-sans antialiased text-[#09090B]">

    <nav class="bg-white border-b border-[#E4E4E7] px-8 py-4 flex justify-between items-center">
        <div class="flex items-center">
            <div>
                <span class="text-xs tracking-[0.2em] uppercase font-light text-[#71717A]">Panel Kontrol // Pegawai</span>
                <h1 class="text-sm font-medium text-[#09090B] mt-0.5">Administrator</h1>
            </div>
            <div class="flex space-x-4 ml-8 border-l border-[#E4E4E7] pl-8">
                <a href="{{ route('admin.dashboard') }}" class="text-xs font-medium text-[#71717A] hover:text-[#09090B]">Log Absensi</a>
                <a href="{{ route('admin.pegawai.index') }}" class="text-xs font-medium text-[#09090B]">Manajemen Pegawai</a>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-xs text-[#71717A] hover:text-[#09090B] underline underline-offset-4">Keluar</button>
        </form>
    </nav>

    <main class="max-w-7xl mx-auto px-8 py-12 grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <div class="bg-white border border-[#E4E4E7] rounded-lg p-6 h-fit shadow-sm">
            <h3 class="text-sm font-semibold tracking-tight text-[#09090B] mb-1">Tambah Pegawai</h3>
            <p class="text-xs text-[#71717A] mb-6">Daun akun fungsional pegawai baru langsung ke sistem.</p>

            @if(session('success'))
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-100 rounded text-xs text-emerald-700">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-100 rounded text-xs text-red-700">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('admin.pegawai.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[10px] uppercase tracking-wider font-medium text-[#71717A] mb-1">Nomor Pegawai</label>
                    <input type="text" name="nomor_pegawai" required class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-1.5 text-xs text-[#09090B] focus:outline-none focus:bg-white focus:border-[#09090B]">
                </div>
                <div>
                    <label class="block text-[10px] uppercase tracking-wider font-medium text-[#71717A] mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-1.5 text-xs text-[#09090B] focus:outline-none focus:bg-white focus:border-[#09090B]">
                </div>
                <div>
                    <label class="block text-[10px] uppercase tracking-wider font-medium text-[#71717A] mb-1">Jabatan / Divisi</label>
                    <input type="text" name="jabatan" required class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-1.5 text-xs text-[#09090B] focus:outline-none focus:bg-white focus:border-[#09090B]">
                </div>
                <div>
                    <label class="block text-[10px] uppercase tracking-wider font-medium text-[#71717A] mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" required class="w-full bg-[#F4F4F5] border border-transparent rounded px-3 py-1.5 text-xs text-[#09090B] focus:outline-none focus:bg-white focus:border-[#09090B]">
                </div>
                <button type="submit" class="w-full bg-[#09090B] text-white text-[11px] font-medium uppercase tracking-widest py-2.5 rounded hover:bg-[#27272A] transition-colors mt-2">
                    Simpan Akun
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white border border-[#E4E4E7] rounded-lg overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F4F4F5] border-b border-[#E4E4E7]">
                        <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Identitas Pegawai</th>
                        <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Jabatan</th>
                        <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4E4E7]">
                    @forelse($pegawai as $p)
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-6 py-4">
                                <div class="text-xs font-semibold text-[#09090B]" id="p-name-{{ $p->id }}">{{ $p->name }}</div>
                                <div class="text-[11px] font-mono text-[#71717A]" id="p-id-{{ $p->id }}">{{ $p->nomor_pegawai }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-[#27272A]" id="p-jabatan-{{ $p->id }}">
                                {{ $p->jabatan }}
                            </td>
                            <td class="px-6 py-4 text-right text-xs space-x-3">
                                <a href="{{ route('admin.pegawai.impersonate', $p->id) }}" class="text-emerald-600 hover:text-emerald-800 underline font-medium inline-block">Impersonate</a>
                                <button onclick="openEditInline({{ $p->id }})" class="text-[#0284C7] hover:underline font-medium">
                                    Ubah
                                </button>
                                <form action="{{ route('admin.pegawai.destroy', $p->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus akun pegawai ini beserta seluruh data log absensinya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 underline font-medium">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        
                        <tr id="edit-row-{{ $p->id }}" class="hidden bg-[#FAFAFA]">
                            <td colspan="3" class="px-6 py-4 border-b border-[#E4E4E7]">
                                <form action="{{ route('admin.pegawai.update', $p->id) }}" method="POST" class="flex flex-wrap items-end gap-4 text-xs">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <span class="block text-[10px] text-[#71717A] mb-1">No Pegawai</span>
                                        <input type="text" name="nomor_pegawai" value="{{ $p->nomor_pegawai }}" required class="border border-[#E4E4E7] rounded px-2 py-1 bg-white">
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-[#71717A] mb-1">Nama</span>
                                        <input type="text" name="name" value="{{ $p->name }}" required class="border border-[#E4E4E7] rounded px-2 py-1 bg-white">
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-[#71717A] mb-1">Jabatan</span>
                                        <input type="text" name="jabatan" value="{{ $p->jabatan }}" required class="border border-[#E4E4E7] rounded px-2 py-1 bg-white">
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-[#71717A] mb-1">Sandi (Isi jika diubah)</span>
                                        <input type="password" name="password" placeholder="••••" class="border border-[#E4E4E7] rounded px-2 py-1 bg-white w-24">
                                    </div>
                                    <div class="flex space-x-2">
                                        <button type="submit" class="bg-[#09090B] text-white px-3 py-1 rounded font-medium">Simpan</button>
                                        <button type="button" onclick="closeEditInline({{ $p->id }})" class="border border-[#E4E4E7] bg-white text-[#71717A] px-3 py-1 rounded">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-xs text-[#71717A]">Belum ada data pegawai terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @if($pegawai->hasPages())
                <div class="px-6 py-3 bg-[#F4F4F5] border-t border-[#E4E4E7] text-xs">
                    {{ $pegawai->links() }}
                </div>
            @endif
        </div>
    </main>

    <script>
        // Logika Micro-Interaction untuk membuka baris form inline edit data pegawai
        function openEditInline(id) {
            document.getElementById(`edit-row-${id}`).classList.remove('hidden');
        }
        function closeEditInline(id) {
            document.getElementById(`edit-row-${id}`).classList.add('hidden');
        }
    </script>
</body>
</html>