<?php

namespace Tests\Unit;

use App\Models\Store;
use App\Services\ShippingService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    public function test_instan_is_unavailable_when_store_in_bandung_and_buyer_in_jakarta(): void
    {
        $store = new Store(['kota' => 'Bandung']);
        // Jakarta Barat coordinates
        $result = ShippingService::daftarKurirUntukToko($store, 1, -6.1674, 106.7637);

        $this->assertGreaterThan(100, $result['jarak_km']);
        $this->assertFalse($result['kurir']['instan']['available']);
        $this->assertTrue($result['kurir']['jne']['available']);
    }

    public function test_instan_is_available_and_price_scales_with_distance(): void
    {
        $store = new Store(['kota' => 'Jakarta Barat']);

        // ~2 km away
        $near = ShippingService::daftarKurirUntukToko($store, 1, -6.1800, 106.7700);
        // ~15 km away
        $far = ShippingService::daftarKurirUntukToko($store, 1, -6.2800, 106.8400);

        $this->assertTrue($near['kurir']['instan']['available']);
        $this->assertTrue($far['kurir']['instan']['available']);
        $this->assertGreaterThan(
            $near['kurir']['instan']['tarif'],
            $far['kurir']['instan']['tarif']
        );
    }

    public function test_uses_biteship_rates_when_api_key_set_and_falls_back_on_error(): void
    {
        config(['services.biteship.api_key' => 'biteship_test_dummy']);
        $store = new Store(['kota' => 'Jakarta Barat']);

        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::sequence()
                ->push([
                    'success' => true,
                    'pricing' => [
                        ['courier_code' => 'jne', 'price' => 19000, 'duration' => '1-2 hari'],
                        ['courier_code' => 'gosend', 'price' => 27000, 'duration' => '1 jam'],
                    ],
                ], 200)
                ->push(['error' => 'Quota exceeded'], 402),
        ]);

        $biteshipRes = ShippingService::daftarKurirUntukToko($store, 1, -6.1800, 106.7700);
        $this->assertSame('biteship', $biteshipRes['source']);
        $this->assertSame(19000, $biteshipRes['kurir']['jne']['tarif']);
        $this->assertSame(27000, $biteshipRes['kurir']['instan']['tarif']);

        // Simulasi kuota Biteship habis (HTTP 402) -> otomatis fallback ke lokal
        $fallbackRes = ShippingService::daftarKurirUntukToko($store, 1, -6.1800, 106.7700);
        $this->assertSame('local', $fallbackRes['source']);
        $this->assertTrue($fallbackRes['kurir']['jne']['available']);
        $this->assertTrue($fallbackRes['kurir']['instan']['available']);
    }
}
