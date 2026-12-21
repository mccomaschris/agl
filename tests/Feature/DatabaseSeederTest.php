<?php

use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Year;

it('seeds a playable fake season into a freshly migrated database', function () {
    $this->seed();

    expect(User::where('admin', true)->pluck('email')->all())->toBe(['admin@example.com'])
        ->and(Year::where('active', true)->value('name'))->toBe((string) now()->year)
        ->and(Player::count())->toBe(24)
        ->and(Score::where('score_type', 'weekly_score')->count())->toBe(6 * 24)
        ->and((int) Player::sum('won'))->toBe((int) Player::sum('lost'))
        ->and((int) Team::sum('points'))->toBe(6 * 12 * 2);
});
