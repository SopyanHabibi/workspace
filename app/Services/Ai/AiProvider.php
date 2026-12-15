<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiProvider implements PlannerProvider
{
    public function propose(string $system, string $user, array $schema): array
    {
        $key = config('services.gemini.key');

        if (! $key) {
            throw new AiException('GEMINI_API_KEY belum diatur di file .env.');
        }

        $model = config('services.gemini.model');

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(90)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'system_instruction' => [
                        'parts' => [['text' => $system]],
                    ],
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [['text' => $user]],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $schema,
                        'temperature' => 0.4,
                        'maxOutputTokens' => 8192,
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini unreachable', ['error' => $e->getMessage()]);

            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.');
        }

        if ($response->failed()) {
            Log::warning('Gemini error', [
                'status' => $response->status(),
                'error' => $response->json('error'),
            ]);

            throw new AiException(match (true) {
                $response->status() === 429 => 'Kuota gratis Gemini sedang habis (batas per menit atau per hari). Tunggu sebentar lalu coba lagi.',
                in_array($response->status(), [400, 401, 403, 404]) => 'Permintaan ditolak. Periksa GEMINI_API_KEY dan GEMINI_MODEL di file .env.',
                default => 'Layanan Gemini sedang sibuk atau bermasalah (kode ' . $response->status() . '). Coba lagi sebentar lagi.',
            });
        }

        if ($block = $response->json('promptFeedback.blockReason')) {
            throw new AiException("Permintaan diblokir oleh layanan AI ({$block}). Ubah isi brief lalu coba lagi.");
        }

        $candidate = $response->json('candidates.0');

        if (($candidate['finishReason'] ?? 'STOP') === 'MAX_TOKENS') {
            throw new AiException('Jawaban AI terpotong karena terlalu panjang. Persingkat brief atau coba generate ulang.');
        }

        // Gabungkan semua bagian teks (abaikan bagian "thought" kalau ada)
        $text = collect($candidate['content']['parts'] ?? [])
            ->reject(fn ($part) => ! empty($part['thought']))
            ->pluck('text')
            ->filter()
            ->implode('');

        // Jaga-jaga kalau model membungkus JSON dengan code fence
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text)));

        $plan = json_decode($text, true);

        if (! is_array($plan)) {
            throw new AiException('AI tidak mengembalikan rancangan yang dapat dibaca. Coba generate ulang.');
        }

        $usage = $response->json('usageMetadata', []);

        return [
            'plan' => $plan,
            'usage' => [
                'input_tokens' => $usage['promptTokenCount'] ?? 0,
                'output_tokens' => ($usage['candidatesTokenCount'] ?? 0) + ($usage['thoughtsTokenCount'] ?? 0),
            ],
        ];
    }
}