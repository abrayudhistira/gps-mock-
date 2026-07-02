<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin — Presensi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-[#FAFAFA] font-sans antialiased text-[#09090B]">

    <nav class="bg-white border-b border-[#E4E4E7] px-8 py-4 flex justify-between items-center">
        <div class="flex items-center">
            <div>
                <span class="text-xs tracking-[0.2em] uppercase font-light text-[#71717A]">Panel Kontrol // Manajemen</span>
                <h1 class="text-sm font-medium text-[#09090B] mt-0.5">Administrator</h1>
            </div>
            <div class="flex space-x-4 ml-8 border-l border-[#E4E4E7] pl-8">
                <a href="{{ route('admin.dashboard') }}" class="text-xs font-medium text-[#09090B]">Log Absensi</a>
                <a href="{{ route('admin.pegawai.index') }}" class="text-xs font-medium text-[#71717A] hover:text-[#09090B] transition-colors">Manajemen Pegawai</a>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-xs text-[#71717A] hover:text-[#09090B] underline underline-offset-4 transition-colors">Keluar</button>
        </form>
    </nav>

    <main class="max-w-7xl mx-auto px-8 py-12">
        
        <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-[#09090B]">Dasbor Analitik Presensi</h2>
                <p class="text-xs text-[#71717A] mt-0.5">Metrik visualisasi log spasial dan ketepatan waktu operasional pegawai.</p>
            </div>
            
            <div class="flex items-center space-x-2 bg-white border border-[#E4E4E7] px-3 py-1.5 rounded shadow-sm">
                <label for="filter-select" class="text-xs text-[#71717A] font-medium">Rentang Data:</label>
                <select id="filter-select" onchange="location = this.value;" class="text-xs bg-transparent font-semibold text-[#09090B] focus:outline-none cursor-pointer">
                    <option value="{{ route('admin.dashboard', ['filter' => 'today']) }}" {{ $filter === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="{{ route('admin.dashboard', ['filter' => '7_days']) }}" {{ $filter === '7_days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="{{ route('admin.dashboard', ['filter' => '30_days']) }}" {{ $filter === '30_days' ? 'selected' : '' }}>1 Bulan Terakhir</option>
                </select>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded text-xs text-emerald-700">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
            
            <div class="bg-white border border-[#E4E4E7] rounded-lg p-6 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#09090B]">Grafik 1 // Tren Akumulasi Kehadiran</h3>
                    <p class="text-[11px] text-[#71717A] mt-0.5">Total volume status kehadiran pegawai dalam rentang yang dipilih.</p>
                </div>
                <div class="w-full h-64">
                    <canvas id="attendanceTrendChart"></canvas>
                </div>
            </div>

            <div class="bg-white border border-[#E4E4E7] rounded-lg p-6 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#09090B]">Grafik 2 // Plot Titik Jam Masuk & Pulang</h3>
                    <p class="text-[11px] text-[#71717A] mt-0.5">Garis merah menunjukkan jam masuk, kemudian garis hijau menunjukkan jam pulang.</p>
                </div>
                <div class="w-full h-64">
                    <canvas id="attendanceScatterChart"></canvas>
                </div>
            </div>

        </div>

        <div class="mb-6 flex justify-between items-end">
            <h2 class="text-sm font-semibold tracking-tight uppercase text-[#71717A]">Entri Log Riwayat Presensi Terkini</h2>
            <div class="text-xs text-[#71717A] font-mono bg-white border border-[#E4E4E7] px-2.5 py-1 rounded">
                Total Baris: {{ $attendances->total() }}
            </div>
        </div>

        <div class="bg-white border border-[#E4E4E7] rounded-lg overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F4F4F5] border-b border-[#E4E4E7]">
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Pegawai</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Tanggal</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Clock In</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">GPS In</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Clock Out</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">GPS Out</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A]">Status</th>
                            <th class="px-6 py-3.5 text-[11px] font-medium uppercase tracking-wider text-[#71717A] text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7]">
                        @forelse($attendances as $attendance)
                            <tr class="hover:bg-[#FAFAFA] transition-colors duration-150 text-xs">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-[#09090B]">{{ $attendance->user->name }}</div>
                                    <div class="text-[11px] text-[#71717A] mt-0.5">{{ $attendance->user->nomor_pegawai }} • {{ $attendance->user->jabatan }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-[#27272A]">
                                    {{ \Carbon\Carbon::parse($attendance->date)->format('Y-m-d') }}
                                </td>
                                <td class="px-6 py-4 font-mono text-[#27272A]">{{ $attendance->clock_in ?? '--:--:--' }}</td>
                                <td class="px-6 py-4 font-mono text-[#0284C7]">
                                    @if($attendance->latitude_in && $attendance->longitude_in)
                                        <a href="http://maps.google.com/?q={{ $attendance->latitude_in }},{{ $attendance->longitude_in }}" target="_blank" class="hover:underline">
                                            {{ round($attendance->latitude_in, 4) }}, {{ round($attendance->longitude_in, 4) }}
                                        </a>
                                    @else <span class="text-[#A1A1AA]">—</span> @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-[#27272A]">{{ $attendance->clock_out ?? '--:--:--' }}</td>
                                <td class="px-6 py-4 font-mono text-[#0284C7]">
                                    @if($attendance->latitude_out && $attendance->longitude_out)
                                        <a href="http://maps.google.com/?q={{ $attendance->latitude_out }},{{ $attendance->longitude_out }}" target="_blank" class="hover:underline">
                                            {{ round($attendance->latitude_out, 4) }}, {{ round($attendance->longitude_out, 4) }}
                                        </a>
                                    @else <span class="text-[#A1A1AA]">—</span> @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($attendance->status === 'present')
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-100 font-medium">Tepat Waktu</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-100 font-medium">Terlambat</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form action="{{ route('admin.attendance.destroy', $attendance->id) }}" method="POST" onsubmit="return confirm('Hapus permanen log ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 underline font-medium">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-12 text-center text-[#71717A]">Tidak ada log data absensi pada rentang ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($attendances->hasPages())
                <div class="px-6 py-4 bg-[#F4F4F5] border-t border-[#E4E4E7]">{{ $attendances->links() }}</div>
            @endif
        </div>
    </main>

    <script>
        // ==========================================
        // CONFIG GRAFIK 1: TREN KEHADIRAN (BAR)
        // ==========================================
        const trendCtx = document.getElementById('attendanceTrendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($chartLabels) !!},
                datasets: [
                    { label: 'Tepat Waktu', data: {!! json_encode($chartPresent) !!}, backgroundColor: 'rgba(16, 185, 129, 0.15)', borderColor: 'rgb(16, 185, 129)', borderWidth: 1.5, borderRadius: 3 },
                    { label: 'Terlambat', data: {!! json_encode($chartLate) !!}, backgroundColor: 'rgba(245, 158, 11, 0.15)', borderColor: 'rgb(245, 158, 11)', borderWidth: 1.5, borderRadius: 3 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 10 }, color: '#71717A' } },
                    y: { grid: { color: '#E4E4E7' }, border: { dash: [4, 4] }, ticks: { stepSize: 1, font: { family: 'Inter', size: 10 }, color: '#71717A' } }
                },
                plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 10, font: { family: 'Inter', size: 11, weight: '500' } } } }
            }
        });

        // =========================================================================
        // FIX CONFIG GRAFIK 2: SEBARAN DOT TIMELINE (SCATTER PLOT)
        // =========================================================================
        const scatterCtx = document.getElementById('attendanceScatterChart').getContext('2d');
        
        function formatDecimalToTime(value) {
            const hours = Math.floor(value);
            const minutes = Math.round((value - hours) * 60);
            return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
        }

        new Chart(scatterCtx, {
            type: 'scatter',
            data: {
                datasets: [
                    {
                        label: 'Clock In (Masuk)',
                        data: {!! json_encode($signInDots) !!},
                        backgroundColor: 'rgba(16, 185, 129, 0.7)', 
                        pointRadius: 6,
                        pointHoverRadius: 8
                    },
                    {
                        label: 'Clock Out (Pulang)',
                        data: {!! json_encode($signOutDots) !!},
                        backgroundColor: 'rgb(59, 130, 246)', 
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'linear',
                        min: 0,   
                        max: 24,  
                        grid: { color: '#E4E4E7' },
                        border: { dash: [4, 4] },
                        ticks: {
                            stepSize: 2,
                            callback: function(value) { return formatDecimalToTime(value); },
                            font: { family: 'Inter', size: 10 },
                            color: '#71717A'
                        },
                        title: { display: true, text: 'Timeline Waktu (WIB)', font: { size: 11, weight: '500' } }
                    },
                    y: {
                        type: 'category', // Mengunci sumbu Y menggunakan array labels root
                        labels: {!! json_encode($registeredIds) !!},
                        grid: { color: '#F4F4F5' },
                        ticks: { font: { family: 'JetBrains Mono, Inter', size: 11 }, color: '#09090B' }
                    }
                },
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const rawObj = context.dataset.data[context.dataIndex];
                                return ` ${rawObj.label} -> ${context.dataset.label}: ${formatDecimalToTime(context.raw.x)} WIB`;
                            }
                        }
                    },
                }
            },
            plugins: [{
                id: 'customRegulasiLines',
                beforeDraw: (chart) => {
                    const { ctx, chartArea: { top, bottom }, scales: { x } } = chart;
                    if (!x) return;
                    
                    ctx.save();
                    
                    // 1. Garis Batas Masuk 08:00
                    const xIn = x.getPixelForValue(8);
                    ctx.strokeStyle = 'rgba(239, 68, 68, 0.5)';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(xIn, top);
                    ctx.lineTo(xIn, bottom);
                    ctx.stroke();

                    // 2. Garis Batas Pulang 17:00
                    const xOut = x.getPixelForValue(17);
                    ctx.strokeStyle = 'rgba(16, 185, 129, 0.5)';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(xOut, top);
                    ctx.lineTo(xOut, bottom);
                    ctx.stroke();
                    
                    ctx.restore();
                }
            }]
        });
    </script>
</body>
</html>