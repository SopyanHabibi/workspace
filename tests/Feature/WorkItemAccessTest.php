<?php

use App\Models\User;
use App\Models\WorkItem;

it('forbids viewing another user\'s work item', function () {
    $owner = User::factory()->create();
    $item = WorkItem::create(['user_id' => $owner->id, 'title' => 'Rahasia']);

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.show', $item))
        ->assertForbidden();
});

it('forbids deleting another user\'s work item', function () {
    $owner = User::factory()->create();
    $item = WorkItem::create(['user_id' => $owner->id, 'title' => 'Rahasia']);

    $this->actingAs(User::factory()->create())
        ->delete(route('inbox.destroy', $item))
        ->assertForbidden();
});