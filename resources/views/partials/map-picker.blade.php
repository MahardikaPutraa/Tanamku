@props([
    'lat' => null,
    'lng' => null,
    'alamatId' => 'alamat',
    'kotaId' => null,
])

@php
    $initLat = old('latitude', $lat);
    $initLng = old('longitude', $lng);
@endphp

@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    @endpush
@endonce

<div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 sm:p-4 space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <span class="block text-xs font-bold text-slate-800">Pilih Titik Lokasi di Peta <span class="text-red-500">*</span></span>
            <span class="block text-[11px] text-slate-500">Geser pin atau klik peta untuk menentukan titik pengiriman &amp; cek jangkauan kurir Instan.</span>
        </div>
        <button type="button" id="btn-gps-location"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-primary text-[11px] font-bold text-primary shadow-2xs transition-colors shrink-0">
            <span>📍 Gunakan Lokasi Saya</span>
        </button>
    </div>

    <div class="relative">
        <div class="flex gap-2">
            <input type="text" id="map-search-input" autocomplete="off"
                   placeholder="Ketik nama tempat, jalan, atau kota (mis. Mercu Buana Meruya, Kebon Jeruk)"
                   class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
            <button type="button" id="btn-map-search"
                    class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900 transition-colors shrink-0">
                Cari
            </button>
        </div>
        <div id="map-search-dropdown"
             class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-xl border border-slate-200 shadow-xl z-30 max-h-56 overflow-y-auto divide-y divide-slate-100"></div>
    </div>

    <div id="tanamku-map-canvas" class="w-full h-56 sm:h-64 rounded-xl border border-slate-200 overflow-hidden z-10 bg-slate-100"></div>

    <input type="hidden" name="latitude" id="input-latitude" value="{{ $initLat }}">
    <input type="hidden" name="longitude" id="input-longitude" value="{{ $initLng }}">

    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
        <span id="map-coords-label" class="font-mono text-slate-600">
            @if ($initLat && $initLng)
                Titik: {{ number_format((float) $initLat, 5) }}, {{ number_format((float) $initLng, 5) }}
            @else
                Belum ada titik dipilih — klik pada peta atau cari alamat.
            @endif
        </span>
        <a id="map-gmaps-link"
           href="{{ $initLat && $initLng ? 'https://maps.google.com/?q=' . $initLat . ',' . $initLng : '#' }}"
           target="_blank" rel="noopener"
           class="{{ $initLat && $initLng ? '' : 'hidden' }} font-bold text-primary hover:underline">
            Buka di Google Maps →
        </a>
    </div>

    @error('latitude')<p class="text-xs text-red-600 font-medium">{{ $message }}</p>@enderror
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof L === 'undefined') return;

        const latInput = document.getElementById('input-latitude');
        const lngInput = document.getElementById('input-longitude');
        const labelEl = document.getElementById('map-coords-label');
        const gmapsLink = document.getElementById('map-gmaps-link');
        const searchInput = document.getElementById('map-search-input');
        const searchBtn = document.getElementById('btn-map-search');
        const dropdown = document.getElementById('map-search-dropdown');
        const gpsBtn = document.getElementById('btn-gps-location');
        const alamatEl = document.getElementById(@json($alamatId));
        const kotaEl = @json($kotaId) ? document.getElementById(@json($kotaId)) : null;

        const defaultLat = parseFloat(latInput.value) || -6.2088;
        const defaultLng = parseFloat(lngInput.value) || 106.8456;
        const hasInitial = Boolean(latInput.value && lngInput.value);

        const map = L.map('tanamku-map-canvas').setView([defaultLat, defaultLng], hasInitial ? 15 : 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        let marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

        function setCoords(lat, lng, shouldReverseGeocode) {
            const latFixed = Number(lat).toFixed(6);
            const lngFixed = Number(lng).toFixed(6);
            latInput.value = latFixed;
            lngInput.value = lngFixed;
            labelEl.textContent = 'Titik: ' + latFixed + ', ' + lngFixed;
            gmapsLink.href = 'https://maps.google.com/?q=' + latFixed + ',' + lngFixed;
            gmapsLink.classList.remove('hidden');

            window.dispatchEvent(new CustomEvent('tanamku:coords-changed', {
                detail: { lat: parseFloat(latFixed), lng: parseFloat(lngFixed) }
            }));

            if (shouldReverseGeocode && alamatEl) {
                fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + latFixed + '&lon=' + lngFixed + '&accept-language=id')
                    .then((r) => r.ok ? r.json() : null)
                    .then((data) => {
                        if (!data) return;
                        if (data.display_name) {
                            alamatEl.value = data.display_name;
                        }
                        if (kotaEl && data.address) {
                            const city = data.address.city || data.address.town || data.address.county || data.address.state_district || '';
                            if (city) kotaEl.value = city;
                        }
                    })
                    .catch(() => {});
            }
        }

        marker.on('dragend', function () {
            const pos = marker.getLatLng();
            setCoords(pos.lat, pos.lng, true);
        });

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            setCoords(e.latlng.lat, e.latlng.lng, true);
        });

        let searchTimer = null;

        function formatPhotonFeature(f) {
            const p = f.properties || {};
            const parts = [p.name, p.street, p.district || p.suburb, p.city || p.county, p.state, p.postcode].filter(Boolean);
            const unique = [...new Set(parts)];
            return {
                title: p.name || p.street || unique[0] || 'Lokasi',
                subtitle: unique.join(', '),
                city: p.city || p.county || p.state || '',
                lat: f.geometry?.coordinates?.[1],
                lng: f.geometry?.coordinates?.[0],
            };
        }

        function renderDropdown(items) {
            dropdown.innerHTML = '';
            if (!items.length) {
                dropdown.innerHTML = '<div class="px-3.5 py-2.5 text-[11px] text-slate-400">Tidak ada saran cocok — coba ketik nama jalan/kecamatan atau geser pin di peta.</div>';
                dropdown.classList.remove('hidden');
                return;
            }

            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-emerald-50/70 transition-colors flex items-start gap-2';

                const icon = document.createElement('span');
                icon.className = 'text-xs mt-0.5 shrink-0';
                icon.textContent = '📍';

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';
                const t = document.createElement('p');
                t.className = 'text-xs font-bold text-slate-800 truncate';
                t.textContent = item.title;
                const s = document.createElement('p');
                s.className = 'text-[11px] text-slate-500 truncate';
                s.textContent = item.subtitle;

                info.appendChild(t);
                info.appendChild(s);
                btn.appendChild(icon);
                btn.appendChild(info);

                btn.addEventListener('click', function () {
                    dropdown.classList.add('hidden');
                    searchInput.value = item.title;
                    map.setView([item.lat, item.lng], 16);
                    marker.setLatLng([item.lat, item.lng]);
                    if (alamatEl && item.subtitle) alamatEl.value = item.subtitle;
                    if (kotaEl && item.city) kotaEl.value = item.city;
                    setCoords(item.lat, item.lng, false);
                });

                dropdown.appendChild(btn);
            });

            dropdown.classList.remove('hidden');
        }

        async function fetchSuggestions(q) {
            if (q.length < 3) {
                dropdown.classList.add('hidden');
                return;
            }

            try {
                // 1. Utamakan Photon (fuzzy & cepat untuk POI + jalan Indonesia)
                const photonRes = await fetch('https://photon.komoot.io/api/?q=' + encodeURIComponent(q) + '&limit=6&lat=-6.2088&lon=106.8456');
                const photonData = await photonRes.json();
                let items = (photonData.features || [])
                    .map(formatPhotonFeature)
                    .filter((i) => Number.isFinite(i.lat) && Number.isFinite(i.lng));

                // 2. Fallback ke Nominatim bila Photon kosong
                if (items.length === 0) {
                    const nomRes = await fetch('https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=5&countrycodes=id&q=' + encodeURIComponent(q));
                    const nomList = await nomRes.json();
                    items = (Array.isArray(nomList) ? nomList : []).map((n) => ({
                        title: (n.display_name || '').split(',')[0] || 'Lokasi',
                        subtitle: n.display_name || '',
                        city: n.address?.city || n.address?.town || n.address?.county || '',
                        lat: parseFloat(n.lat),
                        lng: parseFloat(n.lon),
                    }));
                }

                renderDropdown(items);
            } catch (e) {
                dropdown.classList.add('hidden');
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            searchTimer = setTimeout(() => fetchSuggestions(q), 320);
        });

        searchBtn.addEventListener('click', function () {
            fetchSuggestions(searchInput.value.trim());
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                fetchSuggestions(searchInput.value.trim());
            }
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !dropdown.contains(e.target) && !searchBtn.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
                return;
            }
            gpsBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    setCoords(lat, lng, true);
                    gpsBtn.disabled = false;
                },
                function () {
                    alert('Gagal mengakses lokasi GPS. Pastikan izin lokasi diaktifkan atau pilih titik di peta.');
                    gpsBtn.disabled = false;
                }
            );
        });
    });
</script>
@endpush
