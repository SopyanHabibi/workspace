<?php

namespace App\Services\Ai;

interface ChatProvider
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages  role: user | assistant
     * @return array{text: string, usage: array}
     */
    public function chat(string $system, array $messages, ?array $schema = null): array;
}