<?php

use App\Models\Player;
use App\Models\User;
use App\Models\Year;

it('seeds a freshly migrated database', function () {
    $this->seed();

    expect(User::count())->toBe(50)
        ->and(User::where('admin', true)->count())->toBe(2)
        ->and(Year::where('active', true)->value('name'))->toBe('2024')
        ->and(Player::count())->toBe(264);
});
