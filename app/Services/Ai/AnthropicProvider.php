<?php

namespace App\Services\Ai;

use App\Services\Ai\ChatProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnthropicProvider implements PlannerProvider, ChatProvider
{
    public function propose(string $system, string $user, array $schema): array
    {
        $key = config('services.anthropic.key');

        if (!$key) {
            throw new AiException('ANTHROPIC_API_KEY belum diatur di file .env.');
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
            ])
                ->timeout(90)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('services.anthropic.model'),
                    'max_tokens' => 4000,
                    'system' => $system,
                    'tools' => [
                        [
                            'name' => 'propose_plan',
                            'description' => 'Submit the structured project plan.',
                            'input_schema' => $schema,
                        ]
                    ],
                    'tool_choice' => ['type' => 'tool', 'name' => 'propose_plan'],
                    'messages' => [
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('AI provider unreachable', ['error' => $e->getMessage()]);

            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.');
        }

        if ($response->failed()) {
            Log::warning('AI provider error', [
                'status' => $response->status(),
                'error' => $response->json('error'),
            ]);

            throw new AiException('Layanan AI mengembalikan error (kode ' . $response->status() . '). Periksa API key, model, dan kredit akun.');
        }

        foreach ($response->json('content', []) as $block) {
            if (($block['type'] ?? null) === 'tool_use' && ($block['name'] ?? null) === 'propose_plan') {
                return [
                    'plan' => $block['input'] ?? [],
                    'usage' => $response->json('usage', []),
                ];
            }
        }

        throw new AiException('AI tidak mengembalikan rancangan yang dapat dibaca. Coba generate ulang.');
    }

    public function chat(string $system, array $messages, ?array $schema = null): array
    {
        $key = config('services.anthropic.key');

        if (!$key) {
            throw new AiException('ANTHROPIC_API_KEY belum diatur di file .env.');
        }

        $body = [
            'model' => config('services.anthropic.model'),
            'max_tokens' => 4000,
            'system' => $system,
            'messages' => $messages,
        ];

        if ($schema) {
            $body['tools'] = [
                [
                    'name' => 'respond',
                    'description' => 'Submit the structured response.',
                    'input_schema' => $schema,
                ]
            ];
            $body['tool_choice'] = ['type' => 'tool', 'name' => 'respond'];
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
            ])->timeout(90)->post('https://api.anthropic.com/v1/messages', $body);
        } catch (ConnectionException $e) {
            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.', retryable: true);
        }

        if ($response->failed()) {
            $status = $response->status();

            throw new AiException(
                'Layanan AI mengembalikan error (kode ' . $status . '). Periksa API key, model, dan kredit akun.',
                retryable: $status === 429 || $status >= 500,
            );
        }

        $blocks = collect($response->json('content', []));

        if ($schema) {
            $tool = $blocks->firstWhere('type', 'tool_use');

            if (!$tool) {
                throw new AiException('AI tidak mengembalikan jawaban yang dapat dibaca.');
            }

            return ['text' => json_encode($tool['input']), 'usage' => $response->json('usage', [])];
        }

        return [
            'text' => $blocks->where('type', 'text')->pluck('text')->implode(''),
            'usage' => $response->json('usage', []),
        ];
    }
    public function chatStream(string $system, array $messages, callable $onDelta, ?array $schema = null): array
    {
        $result = $this->chat($system, $messages, $schema);
        $onDelta($result['text']);

        return $result;
    }
}