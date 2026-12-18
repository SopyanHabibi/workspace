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

    public function chat(string $system, array $messages): array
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
                    'max_tokens' => 2000,
                    'system' => $system,
                    'messages' => $messages,
                ]);
        } catch (ConnectionException $e) {
            throw new AiException('Tidak dapat terhubung ke layanan AI. Periksa koneksi internet lalu coba lagi.');
        }

        if ($response->failed()) {
            throw new AiException('Layanan AI mengembalikan error (kode ' . $response->status() . '). Periksa API key, model, dan kredit akun.');
        }

        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        return ['text' => $text, 'usage' => $response->json('usage', [])];
    }
}