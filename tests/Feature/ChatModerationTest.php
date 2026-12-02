<?php

namespace Tests\Feature;

use App\Models\ChatModerationLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatModerationTest extends TestCase
{
    use RefreshDatabase;

    private function createConversation(): array
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'seller']);
        $store = Store::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Kebun Test',
            'slug' => 'kebun-test',
            'deskripsi' => 'Toko tanaman hias test.',
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Test No. 1',
            'kota' => 'Bandung',
            'status' => 'aktif',
        ]);

        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'store_id' => $store->id,
            'last_message_at' => now(),
        ]);

        return [$buyer, $seller, $conversation];
    }

    public function test_buyer_can_send_normal_message_via_api(): void
    {
        [$buyer, , $conversation] = $this->createConversation();

        $res = $this->actingAs($buyer)
            ->postJson(route('chat.store', $conversation), [
                'body' => 'Apakah tanaman ini masih tersedia?',
            ]);

        $res->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Apakah tanaman ini masih tersedia?',
        ]);
    }

    public function test_backend_blocks_wawa_and_slang_phone_even_if_frontend_bypassed(): void
    {
        [$buyer, , $conversation] = $this->createConversation();

        $blockedPayloads = [
            'Hubungi aku lewat wawa.',
            'Nomor saya kocong yapan satu dua tiga.',
            'Pembayaran langsung ke rekening pribadi saya.',
        ];

        foreach ($blockedPayloads as $body) {
            $res = $this->actingAs($buyer)
                ->postJson(route('chat.store', $conversation), ['body' => $body]);

            $res->assertStatus(422)
                ->assertJson([
                    'ok' => false,
                    'blocked' => true,
                    'risk_level' => 'HIGH',
                ]);
        }

        $this->assertSame(0, Message::where('conversation_id', $conversation->id)->count());
        $this->assertSame(3, ChatModerationLog::where('conversation_id', $conversation->id)
            ->where('action_taken', 'blocked')
            ->count());
    }

    public function test_neutral_social_mention_is_allowed_and_flagged_for_audit(): void
    {
        [$buyer, , $conversation] = $this->createConversation();

        $res = $this->actingAs($buyer)
            ->postJson(route('chat.store', $conversation), [
                'body' => 'Saya suka menggunakan Instagram.',
            ]);

        $res->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('chat_moderation_logs', [
            'conversation_id' => $conversation->id,
            'risk_level' => 'MEDIUM',
            'action_taken' => 'flagged',
        ]);
    }
}
