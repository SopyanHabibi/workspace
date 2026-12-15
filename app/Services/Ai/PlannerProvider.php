<?php

namespace App\Services\Ai;

interface PlannerProvider
{
    /**
     * Meminta model menghasilkan data terstruktur sesuai $schema.
     *
     * @return array{plan: array, usage: array}
     */
    public function propose(string $system, string $user, array $schema): array;
}