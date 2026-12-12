<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventResult extends Model
{
    /**
     * The league events results are recorded for, keyed by stored value.
     *
     * @var array<string, string>
     */
    public const EVENTS = [
        'snowball' => 'Snowball Tournament',
        'team_playoff' => 'Team Playoffs',
        'individual_championship' => 'Individual Championship',
        'closest_to_pin' => 'Championship Closest to Pin',
    ];

    protected $guarded = [];

    public function year(): BelongsTo
    {
        return $this->belongsTo(Year::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
