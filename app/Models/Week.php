<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Week extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $with = ['winners', 'year'];

    protected $appends = ['quarter', 'game_name'];

    protected $casts = [
        'week_date' => 'date',
        'ignore_scores' => 'boolean',
        'back_nine' => 'boolean',
    ];

    /**
     * Get the year that owns the week.
     */
    public function year()
    {
        return $this->belongsTo(Year::class);
    }

    public function getQuarterAttribute(): int
    {
        if ($this->week_order >= 1 && $this->week_order <= 5) {
            return 1;
        } elseif ($this->week_order >= 6 && $this->week_order <= 10) {
            return 2;
        } elseif ($this->week_order >= 11 && $this->week_order <= 15) {
            return 3;
        } elseif ($this->week_order >= 16 && $this->week_order <= 20) {
            return 4;
        }
    }

    public function getFormatDateAttribute(): string
    {
        return Carbon::parse($this->week_date)->toFormattedDateString();
    }

    public function getGameNameAttribute(): string
    {
        if ($this->side_games == 'Net') {
            return 'Low Net';
        } elseif ($this->side_games == 'Pin') {
            return 'Closest to the Pin';
        } else {
            return 'Low Putts';
        }
    }

    /**
     * Get the team that owns the Match 1, 1st Team.
     */
    public function team_a(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'a_first_id')->with('onePlayer', 'twoPlayer', 'threePlayer', 'fourPlayer');
    }

    /**
     * Get the team that owns the Match 1, 2nd Team.
     */
    public function team_b(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'a_second_id')->with('onePlayer', 'twoPlayer', 'threePlayer',
            'fourPlayer');
    }

    /**
     * Get the team that owns the Match 2, 1st Team.
     */
    public function team_c(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'b_first_id')->with('onePlayer', 'twoPlayer', 'threePlayer', 'fourPlayer');
    }

    /**
     * Get the team that owns the Match 2, 2nd Team.
     */
    public function team_d(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'b_second_id')->with('onePlayer', 'twoPlayer', 'threePlayer',
            'fourPlayer');
    }

    /**
     * Get the team that owns the Match 3, 1st Team.
     */
    public function team_e(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'c_first_id')->with('onePlayer', 'twoPlayer', 'threePlayer', 'fourPlayer');
    }

    /**
     * Get the team that owns the Match 3, 2nd Team.
     */
    public function team_f(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'c_second_id')->with('onePlayer', 'twoPlayer', 'threePlayer',
            'fourPlayer');
    }

    /**
     * Get the scores for the week.
     */
    /**
     * Load the team_a to team_f relations with their players for many weeks at once, in a fixed
     * number of queries instead of nine per relation.
     *
     * @param  iterable<int, Week>  $weeks
     */
    public static function loadMatchupTeams(iterable $weeks): void
    {
        $columns = [
            'team_a' => 'a_first_id', 'team_b' => 'a_second_id',
            'team_c' => 'b_first_id', 'team_d' => 'b_second_id',
            'team_e' => 'c_first_id', 'team_f' => 'c_second_id',
        ];

        $weeks = collect($weeks);

        $teams = Team::with('onePlayer', 'twoPlayer', 'threePlayer', 'fourPlayer')
            ->findMany($weeks->flatMap(fn (Week $week) => array_map(fn (string $column) => $week->$column, $columns))->filter()->unique()->values())
            ->keyBy('id');

        foreach ($weeks as $week) {
            foreach ($columns as $relation => $column) {
                $week->setRelation($relation, $teams->get($week->$column));
            }
        }
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function winners(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'weekly_winner');
    }

    public function scopeQuarter($query, $quarter, $player_id)
    {
        $splice = null;

        switch ($quarter) {
            case 1:
                $splice = [0, 5];
                break;
            case 2:
                $splice = [6, 10];
                break;
            case 3:
                $splice = [11, 15];
                break;
            case 4:
                $splice = [16, 20];
                break;
        }

        return $query
            ->where('week_order', '>=', $splice[0])
            ->where('week_order', '<=', $splice[1])
            ->with([
                'scores' => function ($query) use ($player_id) {
                    $query->where('player_id', $player_id);
                },
            ]);
    }

    public function firstGroup($teamA, $teamB)
    {
        $players = Player::whereIn('team_id', [$teamA, $teamB]);

        if ($this->quarter == 1 or $this->quarter == 4) {
            $players->whereRaw('(position = 1 or position = 2)');
        } elseif ($this->quarter == 2) {
            $players->whereRaw('(position = 1 or position = 3)');
        } elseif ($this->quarter == 3) {
            $players->whereRaw('(position = 1 or position = 4)');
        }

        return $players->orderBy('position', 'asc')->orderBy('team_id', 'asc')->get();
    }

    /**
     * The player who holds a team's position this week: the one with this week's score row,
     * falling back to the position's original player.
     */
    public function playerFor(int $teamId, int $position): ?Player
    {
        $players = Player::where('team_id', $teamId)->where('position', $position)->orderBy('id');

        return (clone $players)
            ->whereHas('scores', fn ($query) => $query->where('score_type', 'weekly_score')->where('foreign_key', $this->id))
            ->first() ?? $players->first();
    }

    /**
     * Create an empty weekly score row for each team position, given to whoever held it the week before.
     */
    public function createScoreRows(): void
    {
        $previousWeek = Week::where('year_id', $this->year_id)
            ->where('week_order', '<', $this->week_order)
            ->orderBy('week_order', 'desc')
            ->first();

        foreach (Team::where('year_id', $this->year_id)->pluck('id') as $teamId) {
            foreach (range(1, 4) as $position) {
                $player = ($previousWeek ?? $this)->playerFor($teamId, $position);

                if ($player) {
                    Score::firstOrCreate(['player_id' => $player->id, 'score_type' => 'weekly_score', 'foreign_key' => $this->id]);
                }
            }
        }
    }

    public function matchup($selected_matchup): Collection
    {
        $matchups = [
            'a' => [$this->id, $this->a_first_id, $this->a_second_id],
            'b' => [$this->id, $this->b_first_id, $this->b_second_id],
            'c' => [$this->id, $this->c_first_id, $this->c_second_id],
        ];

        return DB::table('scores')
            ->join('players', 'scores.player_id', '=', 'players.id')
            ->join('teams', 'players.team_id', '=', 'teams.id')
            ->join('users', 'players.user_id', '=', 'users.id')
            ->join('weeks', 'scores.foreign_key', '=', 'weeks.id')
            ->select('teams.name as team_name', 'teams.id', 'users.name as player_name', 'players.position as player_position', 'scores.*')
            ->whereRaw('weeks.id = ? and score_type = "weekly_score" and (teams.id =? or teams.id = ?)',
                $matchups[$selected_matchup])
            ->orderBy('players.position', 'asc')
            ->orderBy('teams.name', 'asc')
            ->get();
    }
}
