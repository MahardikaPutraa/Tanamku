<?php

namespace Tests\Unit;

use App\Models\Store;
use App\Services\ShippingService;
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
}
