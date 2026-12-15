<?php

namespace App\Services\Planning;

class PlanRules
{
    public static function rules(): array
    {
        return [
            'plan' => ['required', 'array'],
            'plan.project.name' => ['required', 'string', 'max:255'],
            'plan.project.description' => ['nullable', 'string', 'max:2000'],
            'plan.stages' => ['required', 'array', 'min:1', 'max:15'],
            'plan.stages.*.name' => ['required', 'string', 'max:255'],
            'plan.stages.*.tasks' => ['present', 'array', 'max:50'],
            'plan.stages.*.tasks.*.key' => ['required', 'string', 'max:50'],
            'plan.stages.*.tasks.*.title' => ['required', 'string', 'max:255'],
            'plan.stages.*.tasks.*.importance' => ['required', 'integer', 'between:1,3'],
            'plan.stages.*.tasks.*.due_date' => ['nullable', 'date'],
            'plan.stages.*.tasks.*.depends_on' => ['present', 'array'],
            'plan.stages.*.tasks.*.depends_on.*' => ['string', 'max:50'],
        ];
    }

    public static function attributes(): array
    {
        return [
            'plan.project.name' => 'nama project',
            'plan.stages' => 'tahapan',
            'plan.stages.*.name' => 'nama tahapan',
            'plan.stages.*.tasks.*.title' => 'judul task',
            'plan.stages.*.tasks.*.due_date' => 'tanggal deadline task',
        ];
    }
}