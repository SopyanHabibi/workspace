<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiProvider implements PlannerProvider, ChatProvider
{
    public function propose(string $system, string $user, array $schema): array
    {
        $result = $this->generate($system, [
            ['role' => 'user', 'parts' => [['text' => $user]]],
        ], [
            'responseMimeType' => 'application/json',
            'responseJsonSchema' => $schema,
            'temperature' => 0.4,
            'maxOutputTokens' => 8192,
        ]);

        // Jaga-jaga kalau model membungkus JSON dengan code fence
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($result['text'])));
        $plan = json_decode($text, true);

        if (!is_array($plan)) {
            throw new AiException('AI tidak mengembalikan rancangan yang dapat dibaca. Coba generate ulang.');
        }

        return ['plan' => $plan, 'usage' => $result['usage']];
    }

    public function chat(string $system, array $messages, ?array $schema = null): array
    {
        $contents = $this->toContents($messages);

        $config = ['temperature' => 0.6, 'maxOutputTokens' => 8192];

        if ($schema) {
            $config['responseMimeType'] = 'application/json';
            $config['responseJsonSchema'] = $schema;
        }

        $result = $this->generate($system, $contents, $config);

        if (trim($result['text']) === '') {
            throw new AiException('AI tidak memberikan jawaban. Coba kirim ulang pesanmu.');
        }

        return $result;
    }

    public function chatStream(string $system, array $messages, callable $onDelta, ?array $schema = null): array
    {
        $key = config('services.gemini.key');

        if (!$key) {
            throw new AiException('GEMINI_API_KEY belum diatur di file .env.');
        }

        $model = config('services.gemini.model');
        $config = ['temperature' => 0.6, 'maxOutputTokens' => 8192];

        if ($schema) {
            $config['responseMimeType'] = 'application/json';
            $config['responseJsonSchema'] = $schema;
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->withOptions(['stream' => true])
                ->timeout(120)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:streamGenerateContent?alt=sse", [
                    'system_instruction' => ['parts' => [['text' => $system]]],
                    'contents' => $this->toContents($messages),
                    'generationConfig' => $config,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini unreachable', ['error' => $e->getMessage()]);

            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.', retryable: true);
        }

        if ($response->failed()) {
            throw $this->failure($response);
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $text = '';
        $usage = [];
        $finish = null;

        while (!$body->eof()) {
            $buffer .= $body->read(1024);

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = rtrim(substr($buffer, 0, $pos), "\r");
                $buffer = substr($buffer, $pos + 1);

                if (!str_starts_with($line, 'data:')) {
                    continue;
                }

                $json = json_decode(trim(substr($line, 5)), true);

                if (!is_array($json)) {
                    continue;
                }

                if ($block = $json['promptFeedback']['blockReason'] ?? null) {
                    throw new AiException("Permintaan diblokir oleh layanan AI ({$block}). Ubah isi pesan lalu coba lagi.");
                }

                $candidate = $json['candidates'][0] ?? [];

                foreach ($candidate['content']['parts'] ?? [] as $part) {
                    if (!empty($part['thought']) || !isset($part['text'])) {
                        continue;
                    }

                    $text .= $part['text'];
                    $onDelta($part['text']);
                }

                $finish = $candidate['finishReason'] ?? $finish;
                $usage = $json['usageMetadata'] ?? $usage;
            }
        }

        if ($finish === 'MAX_TOKENS') {
            throw new AiException('Jawaban AI terpotong karena terlalu panjang. Persingkat permintaanmu lalu coba lagi.');
        }

        if (trim($text) === '') {
            throw new AiException('AI tidak memberikan jawaban. Coba kirim ulang pesanmu.');
        }

        return [
            'text' => $text,
            'usage' => [
                'input_tokens' => $usage['promptTokenCount'] ?? 0,
                'output_tokens' => ($usage['candidatesTokenCount'] ?? 0) + ($usage['thoughtsTokenCount'] ?? 0),
            ],
        ];
    }

    private function toContents(array $messages): array
    {
        return array_map(fn($m) => [
            'role' => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $m['content']]],
        ], $messages);
    }

    private function failure(Response $response): AiException
    {
        $status = $response->status();

        Log::warning('Gemini error', ['status' => $status, 'error' => $response->json('error')]);

        return new AiException(match (true) {
            $status === 429 => 'Kuota gratis Gemini sedang habis (batas per menit atau per hari). Tunggu sebentar lalu coba lagi.',
            in_array($status, [400, 401, 403, 404]) => 'Permintaan ditolak oleh Gemini: ' . ($response->json('error.message') ?? 'tanpa detail') . ' (cek GEMINI_API_KEY dan GEMINI_MODEL di .env).',
            default => 'Layanan Gemini sedang sibuk atau bermasalah (kode ' . $status . '). Coba lagi sebentar lagi.',
        }, retryable: $status === 429 || $status >= 500);
    }

    /**
     * @return array{text: string, usage: array}
     */
    private function generate(string $system, array $contents, array $config): array
    {
        $key = config('services.gemini.key');

        if (!$key) {
            throw new AiException('GEMINI_API_KEY belum diatur di file .env.');
        }

        $model = config('services.gemini.model');

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(90)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'system_instruction' => ['parts' => [['text' => $system]]],
                    'contents' => $contents,
                    'generationConfig' => $config,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini unreachable', ['error' => $e->getMessage()]);

            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.');
        }

        if ($response->failed()) {
            throw $this->failure($response);
        }

        if ($block = $response->json('promptFeedback.blockReason')) {
            throw new AiException("Permintaan diblokir oleh layanan AI ({$block}). Ubah isi pesan lalu coba lagi.");
        }

        $candidate = $response->json('candidates.0');

        if (($candidate['finishReason'] ?? 'STOP') === 'MAX_TOKENS') {
            throw new AiException('Jawaban AI terpotong karena terlalu panjang. Persingkat permintaanmu lalu coba lagi.');
        }

        // Gabungkan semua bagian teks (abaikan bagian "thought" kalau ada)
        $text = collect($candidate['content']['parts'] ?? [])
            ->reject(fn($part) => !empty($part['thought']))
            ->pluck('text')
            ->filter()
            ->implode('');

        $usage = $response->json('usageMetadata', []);

        return [
            'text' => $text,
            'usage' => [
                'input_tokens' => $usage['promptTokenCount'] ?? 0,
                'output_tokens' => ($usage['candidatesTokenCount'] ?? 0) + ($usage['thoughtsTokenCount'] ?? 0),
            ],
        ];
    }
}