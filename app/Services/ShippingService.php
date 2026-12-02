<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class ShippingService
{
    /**
     * Daftar kurir ekspedisi & instan yang didukung TanamKu.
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
            ],
            'jnt' => [
                'kode' => 'jnt',
                'nama' => 'J&T Express',
                'estimasi' => '2–3 hari',
                'tarif' => 14000 + (($kelipatanBerat - 1) * 5000),
            ],
            'sicepat' => [
                'kode' => 'sicepat',
                'nama' => 'SiCepat REG',
                'estimasi' => '1–3 hari',
                'tarif' => 13000 + (($kelipatanBerat - 1) * 4000),
            ],
            'instan' => [
                'kode' => 'instan',
                'nama' => 'Instan (GoSend / Grab)',
                'estimasi' => '2–4 jam',
                'tarif' => 25000,
            ],
        ];
    }

    /**
     * Ambil detail satu kurir berdasarkan kode.
     */
    public static function cariKurir(?string $kode, int $jumlahItem = 1): array
    {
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
