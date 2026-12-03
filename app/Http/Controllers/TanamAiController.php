<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TanamAiController extends Controller
{
    private const REFUSAL_MESSAGE = 'Maaf, saya TanamAI yang khusus membantu seputar tanaman dan cara perawatannya saja. Silakan tanyakan apa pun tentang perawatan tanaman hias ya!';

    public function ask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:600'],
            'plant_id' => ['nullable', 'integer', 'exists:plants,id'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'in:user,model'],
            'history.*.text' => ['required_with:history', 'string', 'max:1200'],
        ]);

        $message = trim($data['message']);
        $plant = ! empty($data['plant_id'])
            ? Plant::with(['category:id,nama', 'store:id,nama_toko,kota'])->find($data['plant_id'])
            : null;

        if ($this->isClearlyOffTopic($message, $plant !== null)) {
            return response()->json([
                'ok' => true,
                'reply' => self::REFUSAL_MESSAGE,
                'source' => 'guardrail',
            ]);
        }

        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey !== '') {
            $geminiReply = $this->askGemini($apiKey, $message, $data['history'] ?? [], $plant);
            if ($geminiReply !== null) {
                return response()->json([
                    'ok' => true,
                    'reply' => $geminiReply,
                    'source' => 'gemini',
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'reply' => $this->fallbackPlantAnswer($message, $plant),
            'source' => 'assistant',
        ]);
    }

    private function askGemini(string $apiKey, string $message, array $history, ?Plant $plant): ?string
    {
        $configuredModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $modelsToTry = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-3.5-flash-lite',
            'gemini-2.5-flash-lite',
        ])));

        $systemPrompt = implode("\n", [
            'Kamu adalah TanamAI, asisten ahli tanaman hias dan berkebun di marketplace TanamKu (Indonesia).',
            'ATURAN KETAT (WAJIB DIPATUHI):',
            '1. Kamu HANYA boleh menjawab pertanyaan seputar tanaman, tanaman hias, cara merawat tanaman (penyiraman, pencahayaan, suhu, kelembapan, media tanam, pot, repotting, pemupukan, pemangkasan, perbanyakan), hama & penyakit tanaman, serta rekomendasi pemilihan tanaman.',
            '2. Jika pengguna bertanya di luar topik tanaman dan perawatannya (misalnya: matematika, pemrograman/coding, politik, berita umum, resep masakan non-budidaya, game, curhat, tugas non-botani, dll.), TOLAK DENGAN SOPAN dan jawab persis: "' . self::REFUSAL_MESSAGE . '"',
            '3. Jika pengguna menanyakan cara perawatan yang tidak masuk akal atau berbahaya bagi tanaman (misalnya menyiram dengan bensin, rokok/asap rokok, alkohol, pemutih, dll.), jelaskan dengan tegas namun ramah bahwa cara tersebut tidak benar/berbahaya bagi tanaman, atau tolak jika di luar konteks perawatan tanaman yang wajar.',
            '4. Jawab dengan bahasa Indonesia yang ramah, ringkas, jelas, dan praktis (gunakan poin singkat bila membantu).',
            '5. Jangan mengarang fakta yang tidak pasti; berikan panduan perawatan yang aman dan realistis.',
        ]);

        if ($plant) {
            $systemPrompt .= "\n\nKonteks tanaman yang sedang dilihat pengguna di TanamKu:\n"
                . "- Nama Tanaman: {$plant->nama}\n"
                . '- Kategori: ' . ($plant->category?->nama ?? 'Tanaman Hias') . "\n"
                . '- Deskripsi Produk: ' . mb_substr(strip_tags((string) $plant->deskripsi), 0, 450) . "\n"
                . "- Harga: Rp " . number_format((int) $plant->harga, 0, ',', '.') . " | Stok: {$plant->stok}";
        }

        $contents = [];
        foreach ($history as $turn) {
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $contents[] = [
                'role' => $turn['role'] === 'model' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        foreach ($modelsToTry as $model) {
            try {
                $response = Http::timeout(20)
                    ->acceptJson()
                    ->when(app()->environment('local'), fn ($http) => $http->withoutVerifying())
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemPrompt]],
                        ],
                        'contents' => $contents,
                        'generationConfig' => [
                            'temperature' => 0.4,
                            'maxOutputTokens' => 700,
                        ],
                    ]);

                if ($response->successful()) {
                    $text = $response->json('candidates.0.content.parts.0.text');
                    if (is_string($text) && trim($text) !== '') {
                        return trim($text);
                    }
                }

                Log::warning('TanamAI Gemini error', [
                    'model' => $model,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                if ($response->status() !== 404) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('TanamAI Gemini exception: ' . $e->getMessage());
                break;
            }
        }

        return null;
    }

    private function isClearlyOffTopic(string $message, bool $hasPlantContext): bool
    {
        $lower = mb_strtolower($message);

        $offTopicPatterns = [
            '/\b(presiden|pemilu|partai|politik|dpr|menteri)\b/u',
            '/\b(python|javascript|php|laravel|html|css|coding|program|script|sql|algoritma|bug)\b/u',
            '/\b(bitcoin|crypto|saham|trading|forex|slot|judi)\b/u',
            '/\b(pacar|jodoh|mantan|zodiak|ramalan)\b/u',
            '/\b(film|anime|bola|sepakbola|skor pertandingan|mobile legends|valorant)\b/u',
            '/\b(rokok|roko|merokok|bensin|solar|oli|miras|alkohol|narkoba)\b/u',
            '/\b\d+\s*[\+\-\*\/]\s*\d+\b/u',
        ];

        foreach ($offTopicPatterns as $pattern) {
            if (preg_match($pattern, $lower)) {
                return true;
            }
        }

        $plantKeywords = [
            'tanam', 'rawat', 'merawat', 'perawatan', 'siram', 'menyiram', 'penyiraman',
            'daun', 'akar', 'batang', 'bunga', 'bibit', 'benih', 'tunas', 'stek',
            'pupuk', 'kompos', 'nutrisi', 'pot', 'media', 'tanah', 'sekam', 'cocopeat',
            'cahaya', 'sinar', 'matahari', 'teduh', 'indoor', 'outdoor', 'ruangan', 'kamar',
            'hama', 'kutu', 'ulat', 'jamur', 'busuk', 'layu', 'kuning', 'kering', 'gosong',
            'repotting', 'pindah pot', 'kelembapan', 'semprot', 'mist', 'monstera',
            'aglaonema', 'sukulen', 'kaktus', 'calathea', 'philodendron', 'anggrek',
            'gantung', 'hias', 'mudah', 'pemula', 'cocok', 'tahan', 'beracun', 'kucing',
            'anjing', 'hidup', 'tumbuh', 'sehat', 'segar',
        ];

        foreach ($plantKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                return false;
            }
        }

        // Jika berada di halaman tanaman dan bertanya singkat seperti "ini gimana?" / "bagus ga?"
        if ($hasPlantContext && preg_match('/\b(ini|tanaman ini|dia|produk ini|mudah|susah|aman|cocok)\b/u', $lower)) {
            return false;
        }

        // Sapaan singkat tetap dijawab ramah agar pengguna diarahkan ke topik tanaman
        if (preg_match('/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum|permisi)\b/u', $lower)) {
            return false;
        }

        return true;
    }

    private function fallbackPlantAnswer(string $message, ?Plant $plant): string
    {
        $lower = mb_strtolower($message);

        if (preg_match('/^(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum|permisi)\b/u', $lower) && mb_strlen($lower) < 25) {
            return $plant
                ? "Halo! Saya TanamAI. Mau tanya cara merawat **{$plant->nama}**, jadwal siram, cahaya, atau media tanamnya?"
                : 'Halo! Saya TanamAI. Silakan tanyakan apa saja seputar tanaman hias dan cara perawatannya ya!';
        }

        $nama = $plant?->nama ?? 'tanaman hias ini';
        $kategori = mb_strtolower($plant?->category?->nama ?? '');
        $isSucculent = str_contains($kategori, 'kaktus') || str_contains($kategori, 'sukulen')
            || str_contains(mb_strtolower($nama), 'kaktus') || str_contains(mb_strtolower($nama), 'sukulen');
        $isFlower = str_contains($kategori, 'bunga');

        if (str_contains($lower, 'mudah') || str_contains($lower, 'pemula') || str_contains($lower, 'susah')) {
            if ($isSucculent) {
                return "**{$nama}** tergolong **sangat mudah dirawat** dan cocok untuk pemula:\n"
                    . "• **Siram**: Cukup 1x seminggu saat media benar-benar kering.\n"
                    . "• **Cahaya**: Suka tempat terang / sinar matahari tidak langsung 4–6 jam.\n"
                    . "• **Media**: Pakai media porous (pasir malang + sekam bakar) agar akar tidak busuk.";
            }

            return "**{$nama}** cukup ramah untuk pemula selama kebutuhan dasarnya terjaga:\n"
                . "• **Siram**: 2–3 hari sekali saat 2 cm lapisan atas tanah mulai terasa kering.\n"
                . "• **Cahaya**: Cahaya terang tidak langsung (dekat jendela atau teras teduh).\n"
                . "• **Media & Pot**: Pastikan pot punya lubang drainase agar air tidak menggenang.";
        }

        if (str_contains($lower, 'siram') || str_contains($lower, 'air') || str_contains($lower, 'cahaya') || str_contains($lower, 'matahari') || str_contains($lower, 'indoor')) {
            if ($isSucculent) {
                return "Panduan siram & cahaya untuk **{$nama}**:\n"
                    . "• **Penyiraman**: Tunggu media tanam kering total baru siram (umumnya 5–7 hari sekali).\n"
                    . "• **Pencahayaan**: Tempatkan di area terang atau dekat jendela yang mendapat matahari pagi.\n"
                    . "• **Tips**: Hindari air menggenang di sela daun agar tidak membusuk.";
            }

            $extra = $isFlower ? "• **Pembungaan**: Butuh cahaya terang pagi agar kuncup bunga rajin muncul.\n" : '';

            return "Panduan siram & cahaya untuk **{$nama}**:\n"
                . "• **Penyiraman**: Siram merata 2–3 kali seminggu (pagi atau sore hari), cek kelembapan tanah dengan jari terlebih dahulu.\n"
                . "• **Pencahayaan**: Ideal di cahaya terang tidak langsung (hindari matahari siang terik langsung).\n"
                . $extra
                . "• **Sirkulasi**: Letakkan di ruangan dengan aliran udara baik agar daun tetap segar.";
        }

        if (str_contains($lower, 'layu') || str_contains($lower, 'kuning') || str_contains($lower, 'kering') || str_contains($lower, 'hama') || str_contains($lower, 'kutu') || str_contains($lower, 'jamur')) {
            return "Cara mengatasi daun layu/menguning atau hama pada **{$nama}**:\n"
                . "• **Cek Akar & Tanah**: Jika tanah terlalu becek dan bau, kurangi siram dan ganti media yang lebih porous.\n"
                . "• **Pangkas**: Gunting daun yang sudah menguning penuh agar energi fokus ke tunas baru.\n"
                . "• **Atasi Hama**: Lap daun dengan air + sedikit sabun cuci piring cair atau semprot larutan neem oil tipis-tipis di sore hari.";
        }

        if (str_contains($lower, 'pupuk') || str_contains($lower, 'media') || str_contains($lower, 'pot') || str_contains($lower, 'repotting')) {
            return "Tips media tanam & pemupukan untuk **{$nama}**:\n"
                . "• **Media Tanam**: Gunakan campuran tanah subur, sekam bakar/mentah, dan cocopeat/kompos agar gembur.\n"
                . "• **Pemupukan**: Beri pupuk NPK seimbang atau pupuk daun cair dosis ringan setiap 2–4 minggu.\n"
                . "• **Repotting**: Pindah ke pot 1 ukuran lebih besar jika akar sudah padat atau keluar dari lubang bawah.";
        }

        return "Tips merawat **{$nama}** agar tumbuh subur:\n"
            . "• **Penyiraman**: Cek bagian atas tanah; siram saat mulai kering (jangan sampai tergenang).\n"
            . "• **Cahaya**: Taruh di area terang dengan sinar matahari tidak langsung.\n"
            . "• **Perawatan Rutin**: Bersihkan debu di daun dan beri pupuk ringan sebulan sekali.";
    }
}
