<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-4">
            <h2 class="text-xl font-bold">Panel Presensi Pegawai</h2>
            <p class="text-gray-500">Dapatkan dan kunci lokasi Anda sebelum absen.</p>
        </div>

        <div x-data="{
            lat: null,
            lng: null,
            loading: false,
            getLocation() {
                this.loading = true;
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            this.lat = position.coords.latitude;
                            this.lng = position.coords.longitude;
                            $wire.setLocation(this.lat, this.lng);
                            this.loading = false;
                        },
                        (error) => {
                            alert('Gagal mendapatkan lokasi. Pastikan GPS aktif dan Anda mengizinkan browser mengakses lokasi.');
                            this.loading = false;
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                    );
                } else {
                    alert('Browser Anda tidak mendukung Geolocation.');
                    this.loading = false;
                }
            }
        }">
            
            <div class="mb-4">
                <x-filament::button x-on:click="getLocation()" x-bind:disabled="loading || (lat !== null)">
                    <span x-show="!loading && !lat">Dapatkan Lokasi</span>
                    <span x-show="loading">Mencari satelit GPS...</span>
                    <span x-show="lat !== null">Lokasi Terkunci</span>
                </x-filament::button>
            </div>

            <div x-show="lat !== null" class="mb-6 rounded-xl overflow-hidden border border-gray-200 shadow-sm" style="display: none;">
                <iframe 
                    x-bind:src="`https://maps.google.com/maps?q=${lat},${lng}&z=16&output=embed`" 
                    width="100%" 
                    height="300" 
                    frameborder="0" 
                    style="border:0">
                </iframe>
            </div>

            <div class="mt-6 flex gap-4">
                <x-filament::button wire:click="clockIn" color="success" x-bind:disabled="!lat || !lng" class="w-full justify-center">
                    Clock In (Masuk)
                </x-filament::button>

                <x-filament::button wire:click="clockOut" color="warning" x-bind:disabled="!lat || !lng" class="w-full justify-center">
                    Clock Out (Pulang)
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
