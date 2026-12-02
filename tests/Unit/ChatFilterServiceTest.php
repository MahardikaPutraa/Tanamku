<?php

namespace Tests\Unit;

use App\Services\ChatFilterService;
use Tests\TestCase;

class ChatFilterServiceTest extends TestCase
{
    private ChatFilterService $filter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new ChatFilterService();
    }

    public function test_normal_messages_are_allowed(): void
    {
        $normalMessages = [
            'Apakah tanaman ini masih tersedia?',
            'Berapa harga satu pot?',
            'Bisa dikirim besok?',
            'Saya ingin membeli dua tanaman.',
            'Apakah tanaman ini cocok untuk dekorasi?',
            'Apakah tersedia pengiriman?',
            'Apakah warna daunnya hijau segar?',
            'Bawa pot ukuran 20cm ya kak.',
            'Saya suka menggunakan Instagram.',
        ];

        foreach ($normalMessages as $msg) {
            $res = $this->filter->check($msg);
            $this->assertFalse($res['blocked'], "Pesan normal seharusnya tidak diblokir: {$msg}");
        }
    }

    public function test_medium_risk_mention_without_contact_cue_is_flagged_not_blocked(): void
    {
        $res = $this->filter->check('Saya suka menggunakan Instagram.');

        $this->assertFalse($res['blocked']);
        $this->assertSame(ChatFilterService::RISK_MEDIUM, $res['risk_level']);
    }

    public function test_off_platform_messages_are_blocked(): void
    {
        $blockedMessages = [
            'Chat aku di WhatsApp.',
            'Hubungi aku lewat wawa.',
            'Cari aku di IG.',
            'Pindah ke Telegram saja.',
            'Hubungi nomor 081234567890.',
            'Nomor saya kosong delapan satu dua tiga empat.',
            'Nomor saya kocong yapan satu dua tiga.',
            'WA saya w.a.',
            'Cek akun wh4tsapp saya.',
            'Pembayaran langsung ke rekening pribadi saya.',
            // Variasi tambahan: spasi acak, tanda baca, unicode, leet, konteks
            'Chat ke w h a t s a p p aku ya.',
            'Ini kontak w-a dan w_a saya.',
            'Hubungi 0812-3456-7890 sekarang.',
            "Chat ke wh\u{0430}ts\u{0430}pp ya.", // Cyrillic 'а' homoglyph
            'Bisa lanjut di ｗａｗａ kak.', // Fullwidth unicode
            'Pindah ke telegr4m yuk.',
            'Cek bio Instagram aku.',
            'Hubungi nomor yang ada di foto.',
            'Aku kasih nomor, tapi jangan di sini.',
            'Cari toko saya di aplikasi sebelah.',
            'Nanti aku kasih kontak lewat pesan berikutnya.',
            'Cek link https://contoh-toko.com/produk ini.',
        ];

        foreach ($blockedMessages as $msg) {
            $res = $this->filter->check($msg);
            $this->assertTrue($res['blocked'], "Pesan seharusnya diblokir: {$msg}");
            $this->assertSame(ChatFilterService::RISK_HIGH, $res['risk_level']);
            $this->assertNotEmpty($res['reason']);
        }
    }
}
