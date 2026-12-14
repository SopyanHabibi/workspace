<?php

namespace App\Services\Planning;

class PlanValidator
{
    /**
     * Pemeriksaan logika plan (di luar validasi bentuk data).
     * Dipakai untuk plan buatan manual maupun, nanti, plan buatan AI.
     *
     * @return array<int, string> daftar masalah; kosong = valid
     */
    public static function problems(array $plan): array
    {
        $problems = [];
        $graph = [];

        foreach ($plan['stages'] ?? [] as $stage) {
            foreach ($stage['tasks'] ?? [] as $task) {
                $key = $task['key'];

                if (array_key_exists($key, $graph)) {
                    $problems[] = "Key task \"{$key}\" dipakai lebih dari sekali.";
                }

                $graph[$key] = $task['depends_on'] ?? [];
            }
        }

        if (count($graph) === 0) {
            $problems[] = 'Rancangan harus memiliki minimal satu task.';
        }

        foreach ($graph as $key => $deps) {
            foreach ($deps as $dep) {
                if ($dep === $key) {
                    $problems[] = 'Sebuah task tidak boleh bergantung pada dirinya sendiri.';
                } elseif (! array_key_exists($dep, $graph)) {
                    $problems[] = 'Ada task yang bergantung pada task yang tidak ada.';
                }
            }
        }

        if (empty($problems) && self::hasCycle($graph)) {
            $problems[] = 'Ada dependency melingkar (circular) antar task. Periksa kembali bagian "Depends on".';
        }

        return array_values(array_unique($problems));
    }

    private static function hasCycle(array $graph): bool
    {
        $state = []; // 1 = sedang dikunjungi, 2 = selesai
        $visit = null;

        $visit = function (string $node) use (&$visit, &$state, $graph): bool {
            if (($state[$node] ?? 0) === 1) {
                return true;
            }
            if (($state[$node] ?? 0) === 2) {
                return false;
            }

            $state[$node] = 1;

            foreach ($graph[$node] ?? [] as $next) {
                if ($visit($next)) {
                    return true;
                }
            }

            $state[$node] = 2;

            return false;
        };

        foreach (array_keys($graph) as $node) {
            if ($visit((string) $node)) {
                return true;
            }
        }

        return false;
    }
}