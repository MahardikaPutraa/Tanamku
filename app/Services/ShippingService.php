<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShippingService
{
    public const MAX_INSTAN_KM = 25.0;

    /**
     * Koordinat default kota-kota di Indonesia (fallback jika toko belum set pin peta).
     */
    private const KOORDINAT_KOTA = [
        'bandung' => [-6.9175, 107.6191],
        'jakarta' => [-6.2088, 106.8456],
        'jakarta barat' => [-6.1674, 106.7637],
        'jakarta selatan' => [-6.2615, 106.8106],
        'jakarta timur' => [-6.2250, 106.9004],
        'jakarta utara' => [-6.1384, 106.8639],
        'jakarta pusat' => [-6.1865, 106.8341],
        'bogor' => [-6.5971, 106.8060],
        'depok' => [-6.4025, 106.7942],
        'tangerang' => [-6.1783, 106.6319],
        'tangerang selatan' => [-6.2886, 106.7179],
        'bekasi' => [-6.2383, 106.9756],
        'yogyakarta' => [-7.7956, 110.3695],
        'jogja' => [-7.7956, 110.3695],
        'semarang' => [-6.9667, 110.4167],
        'surabaya' => [-7.2575, 112.7521],
        'malang' => [-7.9666, 112.6326],
        'solo' => [-7.5755, 110.8243],
        'surakarta' => [-7.5755, 110.8243],
        'medan' => [3.5952, 98.6722],
        'denpasar' => [-8.6705, 115.2126],
        'bali' => [-8.6705, 115.2126],
        'makassar' => [-5.1477, 119.4327],
    ];

    /**
     * Daftar kurir dasar (tanpa jarak).
     */
    public static function daftarKurir(int $jumlahItem = 1): array
    {
        $kelipatanBerat = max(1, (int) ceil($jumlahItem / 2));

        return [
            'jne' => [
                'kode' => 'jne',
                'nama' => 'JNE Reguler',
                'estimasi' => '2–3 hari',
                'tarif' => 15000 + (($kelipatanBerat - 1) * 5000),
                'available' => true,
                'reason' => null,
            ],
            'jnt' => [
                'kode' => 'jnt',
                'nama' => 'J&T Express',
                'estimasi' => '2–3 hari',
                'tarif' => 14000 + (($kelipatanBerat - 1) * 5000),
                'available' => true,
                'reason' => null,
            ],
            'sicepat' => [
                'kode' => 'sicepat',
                'nama' => 'SiCepat REG',
                'estimasi' => '1–3 hari',
                'tarif' => 13000 + (($kelipatanBerat - 1) * 4000),
                'available' => true,
                'reason' => null,
            ],
            'instan' => [
                'kode' => 'instan',
                'nama' => 'Instan (GoSend / Grab)',
                'estimasi' => '1–3 jam',
                'tarif' => 25000,
                'available' => false,
                'reason' => 'Pilih titik lokasi di peta untuk cek jangkauan Instan (maks. 25 km).',
            ],
        ];
    }

    /**
     * Daftar kurir untuk toko tertentu berdasarkan koordinat pembeli (Biteship + fallback lokal Haversine).
     *
     * @return array{jarak_km: ?float, source: string, kurir: array<string, array<string, mixed>>}
     */
    public static function daftarKurirUntukToko(Store $store, int $jumlahItem = 1, ?float $buyerLat = null, ?float $buyerLng = null): array
    {
        $daftar = self::daftarKurir($jumlahItem);
        $storeCoords = self::koordinatToko($store);
        $jarakKm = null;

        if ($storeCoords && $buyerLat !== null && $buyerLng !== null) {
            $jarakKm = self::hitungJarakKm($storeCoords[0], $storeCoords[1], $buyerLat, $buyerLng);
        }

        if ($jarakKm === null) {
            $daftar['instan']['available'] = false;
            $daftar['instan']['reason'] = 'Tentukan titik lokasi di peta untuk cek kurir Instan (maks. 25 km).';
        } elseif ($jarakKm > self::MAX_INSTAN_KM) {
            $daftar['instan']['available'] = false;
            $daftar['instan']['reason'] = 'Tidak tersedia — jarak ' . number_format($jarakKm, 1, ',', '.') . ' km (maks. ' . (int) self::MAX_INSTAN_KM . ' km).';
        } else {
            // Tarif Instan dinamis berdasarkan jarak: Rp 12.000 (<= 2 km) + Rp 2.500/km berikutnya
            $tarifInstan = 12000 + (int) (round(max(0.0, $jarakKm - 2.0) * 5) * 500);
            $daftar['instan']['available'] = true;
            $daftar['instan']['tarif'] = $tarifInstan;
            $daftar['instan']['estimasi'] = $jarakKm <= 8 ? '1–2 jam' : '2–4 jam';
            $daftar['instan']['reason'] = 'Jarak ' . number_format($jarakKm, 1, ',', '.') . ' km';
        }

        $source = 'local';
        $biteshipRates = self::cekTarifBiteship($storeCoords, $jumlahItem, $buyerLat, $buyerLng, $jarakKm);
        if ($biteshipRates !== null) {
            $source = 'biteship';
            foreach ($biteshipRates as $kode => $override) {
                if (isset($daftar[$kode])) {
                    $daftar[$kode] = array_merge($daftar[$kode], $override);
                }
            }
        }

        return [
            'jarak_km' => $jarakKm,
            'source' => $source,
            'kurir' => $daftar,
        ];
    }

    /**
     * Ambil tarif kurir langsung dari Biteship API (mengembalikan null bila gagal/kuota habis agar fallback ke lokal).
     */
    private static function cekTarifBiteship(?array $storeCoords, int $jumlahItem, ?float $buyerLat, ?float $buyerLng, ?float $jarakKm): ?array
    {
        $apiKey = (string) config('services.biteship.api_key');
        if ($apiKey === '' || ! $storeCoords || $buyerLat === null || $buyerLng === null) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $apiKey,
            ])
                ->acceptJson()
                ->timeout(5)
                ->post('https://api.biteship.com/v1/rates/couriers', [
                    'origin_latitude' => $storeCoords[0],
                    'origin_longitude' => $storeCoords[1],
                    'destination_latitude' => $buyerLat,
                    'destination_longitude' => $buyerLng,
                    'couriers' => 'jne,jnt,sicepat,gosend,grab',
                    'items' => [
                        [
                            'name' => 'Tanaman Hias TanamKu',
                            'value' => 50000 * max(1, $jumlahItem),
                            'weight' => 500 * max(1, $jumlahItem),
                            'quantity' => 1,
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::info('[Biteship] Fallback ke tarif lokal (HTTP ' . $response->status() . ')');
                return null;
            }

            $pricing = $response->json('pricing');
            if (! is_array($pricing) || empty($pricing)) {
                return null;
            }

            $mapped = [];
            foreach ($pricing as $row) {
                $company = mb_strtolower((string) ($row['courier_code'] ?? ''));
                $price = (int) ($row['price'] ?? 0);
                if ($price <= 0) {
                    continue;
                }

                $durasi = trim((string) ($row['duration'] ?? ''));
                if ($company === 'jne' && ! isset($mapped['jne'])) {
                    $mapped['jne'] = ['tarif' => $price, 'estimasi' => $durasi ?: '2–3 hari', 'available' => true];
                } elseif ($company === 'jnt' && ! isset($mapped['jnt'])) {
                    $mapped['jnt'] = ['tarif' => $price, 'estimasi' => $durasi ?: '2–3 hari', 'available' => true];
                } elseif ($company === 'sicepat' && ! isset($mapped['sicepat'])) {
                    $mapped['sicepat'] = ['tarif' => $price, 'estimasi' => $durasi ?: '1–3 hari', 'available' => true];
                } elseif (in_array($company, ['gosend', 'grab'], true) && $jarakKm !== null && $jarakKm <= self::MAX_INSTAN_KM && ! isset($mapped['instan'])) {
                    $mapped['instan'] = [
                        'tarif' => $price,
                        'estimasi' => $durasi ?: '1–3 jam',
                        'available' => true,
                        'reason' => 'Jarak ' . number_format($jarakKm, 1, ',', '.') . ' km',
                    ];
                }
            }

            return ! empty($mapped) ? $mapped : null;
        } catch (\Throwable $e) {
            Log::info('[Biteship] Fallback ke tarif lokal: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ambil koordinat toko (prioritas koordinat toko, fallback ke koordinat kota).
     */
    public static function koordinatToko(Store $store): ?array
    {
        if (! is_null($store->latitude) && ! is_null($store->longitude)) {
            return [(float) $store->latitude, (float) $store->longitude];
        }

        $kota = mb_strtolower(trim((string) $store->kota));
        if (isset(self::KOORDINAT_KOTA[$kota])) {
            return self::KOORDINAT_KOTA[$kota];
        }

        foreach (self::KOORDINAT_KOTA as $nama => $coords) {
            if ($kota !== '' && str_contains($kota, $nama)) {
                return $coords;
            }
        }

        return null;
    }

    /**
     * Hitung jarak antar dua titik koordinat dalam kilometer (Haversine).
     */
    public static function hitungJarakKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 1);
    }

    /**
     * Ambil detail satu kurir berdasarkan kode.
     */
    public static function cariKurir(?string $kode, int $jumlahItem = 1, ?Store $store = null, ?float $buyerLat = null, ?float $buyerLng = null): array
    {
        if ($store !== null) {
            $hasil = self::daftarKurirUntukToko($store, $jumlahItem, $buyerLat, $buyerLng);

            return $hasil['kurir'][$kode] ?? $hasil['kurir']['jne'];
        }

        $daftar = self::daftarKurir($jumlahItem);

        return $daftar[$kode] ?? $daftar['jne'];
    }

    /**
     * Buat nomor resi otomatis jika penjual tidak mengisi manual.
     */
    public static function generateResi(Order $order): string
    {
        $prefix = strtoupper($order->kurir ?: 'TMK');

        return $prefix . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }
}
