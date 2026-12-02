<?php

namespace App\Http\Controllers;

use App\Models\ChatModerationLog;
use App\Models\Conversation;
use App\Models\Plant;
use App\Models\Store;
use App\Services\ChatFilterService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /**
     * Daftar percakapan milik buyer atau seller yang sedang login.
     */
    public function index()
    {
        $user = auth()->user();
        $conversations = $this->userConversations($user);

        return view('chat.index', compact('conversations'));
    }

    /**
     * Daftar percakapan (JSON) untuk widget chat kanan bawah.
     */
    public function widgetList()
    {
        $user = auth()->user();
        $conversations = $this->userConversations($user);
        $isSeller = $user->isSeller();

        return response()->json([
            'unread_total' => $conversations->sum('unread_count'),
            'items' => $conversations->map(fn ($c) => [
                'id' => $c->id,
                'name' => $isSeller ? ($c->buyer?->name ?? 'Pembeli') : ($c->store?->nama_toko ?? 'Toko'),
                'subtitle' => $isSeller ? 'Pembeli' : ($c->store?->kota ?? ''),
                'plant_name' => $c->plant?->nama,
                'last_message' => $c->latestMessage?->body ?? 'Belum ada pesan',
                'time' => $c->last_message_at?->diffForHumans() ?? '',
                'unread' => (int) $c->unread_count,
            ])->values(),
        ]);
    }

    /**
     * Mulai atau buka percakapan buyer dengan toko tertentu.
     */
    public function start(Request $request, Store $store)
    {
        $user = auth()->user();
        abort_if(! $store->isAktif(), 404);

        if (! $user->isBuyer()) {
            $msg = 'Hanya akun Pembeli yang dapat memulai chat dengan toko.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        $plant = null;
        if ($request->filled('plant')) {
            $plant = Plant::where('slug', $request->input('plant'))
                ->where('store_id', $store->id)
                ->first();
        }

        $conversation = Conversation::firstOrCreate(
            [
                'buyer_id' => $user->id,
                'store_id' => $store->id,
            ],
            [
                'plant_id' => $plant?->id,
                'last_message_at' => now(),
            ]
        );

        if ($plant && $conversation->plant_id !== $plant->id) {
            $conversation->update(['plant_id' => $plant->id]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'conversation_id' => $conversation->id,
            ]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    /**
     * Tampilkan ruang obrolan.
     */
    public function show(Conversation $conversation)
    {
        $user = auth()->user();
        $this->authorizeParticipant($user, $conversation);

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $conversation->load(['buyer', 'store', 'plant', 'messages.sender']);
        $conversations = $this->userConversations($user);

        return view('chat.show', compact('conversation', 'conversations'));
    }

    /**
     * Kirim pesan baru (diblokir otomatis jika terdeteksi pesan sensitif).
     */
    public function store(Request $request, Conversation $conversation, ChatFilterService $filter)
    {
        $user = auth()->user();
        $this->authorizeParticipant($user, $conversation);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'Pesan tidak boleh kosong.',
            'body.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $check = $filter->check($data['body']);
        if ($check['risk_level'] !== ChatFilterService::RISK_LOW) {
            ChatModerationLog::create([
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'category' => $check['category'] ?? 'suspicious_mention',
                'risk_level' => $check['risk_level'],
                'action_taken' => $check['blocked'] ? 'blocked' : 'flagged',
                'matched_rules' => $check['matched_rules'],
                'snippet' => $check['masked_snippet'],
            ]);
        }

        if ($check['blocked']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'blocked' => true,
                    'risk_level' => $check['risk_level'],
                    'message' => $check['reason'],
                ], 422);
            }

            return back()->with('error', $check['reason'])->withInput();
        }

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'plant_id' => $conversation->plant_id,
            'body' => trim($data['body']),
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'item' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $user->name,
                    'time' => $message->created_at->format('H:i'),
                ],
            ]);
        }

        return back();
    }

    /**
     * Ambil pesan baru untuk polling chat.
     */
    public function poll(Request $request, Conversation $conversation)
    {
        $user = auth()->user();
        $this->authorizeParticipant($user, $conversation);

        $afterId = (int) $request->query('after_id', 0);
        $conversation->loadMissing(['buyer', 'store', 'plant']);
        $isSeller = $user->isSeller();

        $messages = $conversation->messages()
            ->with('sender')
            ->where('id', '>', $afterId)
            ->get();

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'name' => $isSeller ? ($conversation->buyer?->name ?? 'Pembeli') : ($conversation->store?->nama_toko ?? 'Toko'),
                'subtitle' => $isSeller ? 'Pembeli TanamKu' : ($conversation->store?->kota ?? ''),
                'plant' => $conversation->plant ? [
                    'nama' => $conversation->plant->nama,
                    'harga' => $conversation->plant->harga_rupiah,
                    'url' => route('plants.show', $conversation->plant),
                ] : null,
            ],
            'items' => $messages->map(fn ($m) => [
                'id' => $m->id,
                'body' => $m->body,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender?->name ?? 'Pengguna',
                'time' => $m->created_at->format('H:i'),
            ])->values(),
        ]);
    }

    private function authorizeParticipant($user, Conversation $conversation): void
    {
        $isBuyer = $conversation->buyer_id === $user->id;
        $isSeller = $user->isSeller() && $user->store && $user->store->id === $conversation->store_id;

        abort_if(! $isBuyer && ! $isSeller, 403);
    }

    private function userConversations($user)
    {
        $query = Conversation::with(['buyer', 'store', 'plant', 'latestMessage'])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_id', '!=', $user->id)
                    ->where('is_read', false),
            ]);

        if ($user->isSeller() && $user->store) {
            $query->where('store_id', $user->store->id);
        } else {
            $query->where('buyer_id', $user->id);
        }

        return $query->orderByDesc('last_message_at')->orderByDesc('id')->get();
    }
}
