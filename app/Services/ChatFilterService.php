<?php

namespace App\Services;

class ChatFilterService
{
    public const RISK_LOW = 'LOW';
    public const RISK_MEDIUM = 'MEDIUM';
    public const RISK_HIGH = 'HIGH';

    /**
     * Peta homoglyph Unicode umum ke huruf Latin ASCII.
     */
    private const HOMOGLYPHS = [
        'а' => 'a', 'А' => 'a', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', '＠' => '@',
        'е' => 'e', 'Е' => 'e', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'о' => 'o', 'О' => 'o', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'р' => 'p', 'Р' => 'p',
        'с' => 'c', 'С' => 'c',
        'і' => 'i', 'І' => 'i', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'у' => 'y', 'У' => 'y',
        'х' => 'x', 'Х' => 'x',
        'к' => 'k', 'К' => 'k',
        'м' => 'm', 'М' => 'm',
        'т' => 't', 'Т' => 't',
        'н' => 'h', 'Н' => 'h',
        'в' => 'b', 'В' => 'b',
        'ｗ' => 'w', 'ａ' => 'a', 'ｉ' => 'i', 'ｇ' => 'g',
    ];

    /**
     * Evaluasi pesan dengan multi-layer normalization & context-aware detection.
     *
     * @return array{
     *   blocked: bool,
     *   risk_level: string,
     *   category: ?string,
     *   matched_rules: array<int, string>,
     *   reason: ?string,
     *   masked_snippet: string
     * }
     */
    public function check(string $text): array
    {
        $raw = trim($text);
        $unicodeClean = $this->normalizeUnicode($raw);
        $lower = mb_strtolower($unicodeClean);
        $leetDecoded = $this->decodeLeetWords($lower);
        $matchedRules = [];
        $category = null;
        $risk = self::RISK_LOW;

        // Layer A: Deteksi tautan eksternal & email
        if ($this->hasExternalLinkOrEmail($lower)) {
            $matchedRules[] = 'external_link_or_email';
            $category = 'external_link';
            $risk = self::RISK_HIGH;
        }

        // Layer B: Deteksi nomor telepon (angka langsung, spasi/simbol, maupun kata/bahasa bayi)
        if ($this->hasPhoneOrMaskedDigits($lower)) {
            $matchedRules[] = 'phone_or_masked_digits';
            $category ??= 'phone_number';
            $risk = self::RISK_HIGH;
        }

        // Layer C: Deteksi aplikasi eksternal dengan normalisasi pemisahan karakter (w.a, w a, wh4tsapp, wawa)
        $appMatch = $this->detectExternalApp($lower, $leetDecoded);
        if ($appMatch !== null) {
            $matchedRules[] = $appMatch['rule'];
            $category ??= 'external_app';
            if ($appMatch['risk'] === self::RISK_HIGH) {
                $risk = self::RISK_HIGH;
            } elseif ($risk === self::RISK_LOW) {
                $risk = self::RISK_MEDIUM;
            }
        }

        // Layer D: Deteksi ajakan transaksi / kontak di luar TanamKu (context-aware)
        $contextMatch = $this->detectOffPlatformContext($lower, $leetDecoded);
        if ($contextMatch !== null) {
            $matchedRules[] = $contextMatch['rule'];
            $category ??= $contextMatch['category'];
            $risk = self::RISK_HIGH;
        }

        $blocked = $risk === self::RISK_HIGH;

        return [
            'blocked' => $blocked,
            'risk_level' => $risk,
            'category' => $category,
            'matched_rules' => array_values(array_unique($matchedRules)),
            'reason' => $blocked ? config('chat_moderation.rejection_message') : null,
            'masked_snippet' => $this->maskSnippet($raw),
        ];
    }

    private function normalizeUnicode(string $text): string
    {
        $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $clean = strtr($clean, self::HOMOGLYPHS);

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($clean, \Normalizer::FORM_KC);
            if (is_string($normalized)) {
                $clean = $normalized;
            }
        }

        return $clean;
    }

    private function decodeLeetWords(string $lower): string
    {
        $tokens = preg_split('/\s+/', $lower) ?: [];
        $rebuilt = [];
        $singleBuffer = '';

        foreach ($tokens as $tok) {
            $stripped = preg_replace('/[^a-z0-9]/', '', $tok) ?? '';
            if (strlen($stripped) === 1 && ctype_alpha($stripped)) {
                $singleBuffer .= $stripped;
                continue;
            }
            if ($singleBuffer !== '') {
                $rebuilt[] = $singleBuffer;
                $singleBuffer = '';
            }
            $rebuilt[] = $tok;
        }
        if ($singleBuffer !== '') {
            $rebuilt[] = $singleBuffer;
        }

        $joined = implode(' ', $rebuilt);

        return preg_replace_callback('/\b[a-z0-9@$._-]{2,}\b/', function ($m) {
            $w = $m[0];
            if (! preg_match('/[a-z]/', $w)) {
                return $w;
            }
            $compact = preg_replace('/[._\-@]+/', '', $w) ?? $w;

            return strtr($compact, [
                '4' => 'a',
                '3' => 'e',
                '1' => 'i',
                '0' => 'o',
                '5' => 's',
                '7' => 't',
            ]);
        }, $joined) ?? $joined;
    }

    private function hasExternalLinkOrEmail(string $lower): bool
    {
        return (bool) (
            preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $lower)
            || preg_match('/(https?:\/\/|www\.|wa\.me|t\.me|bit\.ly|linktr\.ee)/i', $lower)
            || preg_match('/\b[a-z0-9\-]+\.(com|id|net|org|co\.id|xyz|me|shop|store)\b/i', $lower)
        );
    }

    private function hasPhoneOrMaskedDigits(string $lower): bool
    {
        $digitsOnly = preg_replace('/[^\d]/', '', $lower) ?? '';
        if (strlen($digitsOnly) >= 8 || preg_match('/(\+?\s*62|0\s*8)[\d\s\-\.\(\)]{5,}/', $lower)) {
            return true;
        }

        $map = config('chat_moderation.number_words', []);
        $words = preg_split('/[^a-z0-9]+/', $lower, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $digitStream = '';
        $spokenCount = 0;
        foreach ($words as $w) {
            if (isset($map[$w])) {
                $digitStream .= $map[$w];
                $spokenCount++;
            } elseif (ctype_digit($w)) {
                $digitStream .= $w;
            }
        }

        if (strlen($digitStream) >= 7) {
            return true;
        }

        if ($spokenCount >= 3 && (str_starts_with($digitStream, '08') || str_starts_with($digitStream, '628') || str_starts_with($digitStream, '8'))) {
            return strlen($digitStream) >= 4;
        }

        return false;
    }

    private function detectExternalApp(string $lower, string $leetDecoded): ?array
    {
        $messagingApps = config('chat_moderation.messaging_apps', []);
        $socialApps = config('chat_moderation.social_apps', []);
        $cues = config('chat_moderation.contact_cues', []);

        $haystack = $lower . ' ' . $leetDecoded;

        foreach ($messagingApps as $app) {
            if (preg_match('/\b' . preg_quote($app, '/') . '\b/i', $haystack)) {
                return [
                    'rule' => 'messaging_app:' . $app,
                    'risk' => self::RISK_HIGH,
                ];
            }
        }

        if (preg_match('/\bw[\s._\-@]+a\b/i', $lower)) {
            return [
                'rule' => 'messaging_app:obfuscated_wa',
                'risk' => self::RISK_HIGH,
            ];
        }

        foreach ($socialApps as $app) {
            if (preg_match('/\b' . preg_quote($app, '/') . '\b/i', $haystack)) {
                $hasCue = false;
                foreach ($cues as $cue) {
                    if (preg_match('/\b' . preg_quote($cue, '/') . '\b/i', $haystack)) {
                        $hasCue = true;
                        break;
                    }
                }

                return [
                    'rule' => 'social_app:' . $app . ($hasCue ? '_with_cue' : '_mention'),
                    'risk' => $hasCue ? self::RISK_HIGH : self::RISK_MEDIUM,
                ];
            }
        }

        return null;
    }

    private function detectOffPlatformContext(string $lower, string $leetDecoded): ?array
    {
        $text = $lower . ' ' . $leetDecoded;

        $rules = [
            ['off_platform_payment', 'off_platform_payment', '/\b(transfer\s*langsung|tf\s*langsung|rekening\s*(pribadi|saya|aku|ku)|no\.?\s*rek|norek|bayar\s*di\s*luar|bayar\s*diluar)\b/i'],
            ['contact_evasion', 'hidden_contact_phrase', '/\b(nomor\s*pribadi|kontak\s*pribadi|kasih\s*nomor|kirim\s*nomor|kasih\s*kontak|kirim\s*kontak|nomor\s*(yang\s*)?ada\s*di\s*foto|cek\s*bio|pesan\s*berikutnya)\b/i'],
            ['platform_redirect', 'competitor_redirect', '/\b(aplikasi\s*sebelah|app\s*sebelah|toko\s*sebelah|marketplace\s*lain|beli\s*di\s*luar)\b/i'],
        ];

        foreach ($rules as [$category, $ruleName, $pattern]) {
            if (preg_match($pattern, $text)) {
                return [
                    'category' => $category,
                    'rule' => $ruleName,
                ];
            }
        }

        return null;
    }

    private function maskSnippet(string $text): string
    {
        $masked = preg_replace('/\d/', '*', $text) ?? $text;

        return mb_substr($masked, 0, 115);
    }
}
