<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkItem;

class WorkItemPolicy
{
    public function view(User $user, WorkItem $workItem): bool
    {
        return $workItem->user_id === $user->id;
    }

    public function update(User $user, WorkItem $workItem): bool
    {
        return $this->view($user, $workItem);
    }

    public function delete(User $user, WorkItem $workItem): bool
    {
        return $this->view($user, $workItem);
    }
}