<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Score extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Handicap strokes are given on holes in this order, hardest (1) first, for holes 1 to 9.
     */
    public const STROKE_INDEX = [8, 2, 6, 3, 4, 9, 5, 7, 1];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function week(): BelongsTo
    {
        return $this->belongsTo(Week::class, 'foreign_key');
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(Year::class);
    }

    /**
     * Weekly scores that have been entered, either with strokes or marked absent.
     */
    public function scopePlayed(Builder $query): void
    {
        $query->where('score_type', 'weekly_score')
            ->where(fn (Builder $query) => $query->where('gross', '>', 0)->orWhere('absent', true));
    }

    /**
     * The handicap played with: the substitute's when one was recorded, otherwise the member's for the week's quarter.
     */
    public function playingHandicap(): int
    {
        if ($this->substitute_id && $this->substitute_handicap !== null) {
            return (int) $this->substitute_handicap;
        }

        return $this->memberHandicap();
    }

    /**
     * The member's handicap for the week's quarter.
     */
    public function memberHandicap(): int
    {
        $field = match (true) {
            $this->week->week_order <= 5 => 'hc_first',
            $this->week->week_order <= 10 => 'hc_second',
            $this->week->week_order <= 15 => 'hc_third',
            default => 'hc_fourth',
        };

        return (int) $this->player->$field;
    }

    /**
     * Match-play result of each hole against an opponent. A score more than two over the opponent's
     * on a hole counts as two over, and the higher handicap gets strokes on the hardest holes.
     *
     * @param  array<int, int>  $holes  The player's nine gross hole scores, 0 when not entered.
     * @param  array<int, int>  $opponentHoles  The opponent's nine gross hole scores, 0 when not entered.
     * @return list<array{strokes: int, max: int|null, overMax: bool, result: 'won'|'lost'|'halved'|null}>
     */
    public static function holeResults(array $holes, array $opponentHoles, int $handicap, int $opponentHandicap): array
    {
        $strokesOn = function (int $difference, int $strokeIndex): int {
            if ($difference <= 0) {
                return 0;
            }

            return intdiv($difference, 9) + ($difference % 9 >= $strokeIndex ? 1 : 0);
        };

        $results = [];

        foreach (array_values($holes) as $i => $mine) {
            $mine = (int) $mine;
            $theirs = (int) array_values($opponentHoles)[$i];
            $strokes = $strokesOn($handicap - $opponentHandicap, self::STROKE_INDEX[$i]);
            $opponentStrokes = $strokesOn($opponentHandicap - $handicap, self::STROKE_INDEX[$i]);
            $max = $theirs > 0 ? $theirs + 2 : null;

            $result = null;

            if ($mine > 0 && $theirs > 0) {
                $net = min($mine, $theirs + 2) - $strokes;
                $opponentNet = min($theirs, $mine + 2) - $opponentStrokes;
                $result = $net < $opponentNet ? 'won' : ($net > $opponentNet ? 'lost' : 'halved');
            }

            $results[] = [
                'strokes' => $strokes,
                'max' => $max,
                'overMax' => $max !== null && $mine > $max,
                'result' => $result,
            ];
        }

        return $results;
    }

    public function opponent(): Player|false
    {
        if ($this->score_type != 'weekly_score') {
            return false;
        }

        $week = Week::find($this->foreign_key);
        $player = Player::find($this->player_id);
        $team = Team::find($player->team_id);

        $opponent_team_id = null;

        if ($team->id == $week->a_first_id) {
            $opponent_team_id = $week->a_second_id;
        } elseif ($team->id == $week->a_second_id) {
            $opponent_team_id = $week->a_first_id;
        } elseif ($team->id == $week->b_first_id) {
            $opponent_team_id = $week->b_second_id;
        } elseif ($team->id == $week->b_second_id) {
            $opponent_team_id = $week->b_first_id;
        } elseif ($team->id == $week->c_first_id) {
            $opponent_team_id = $week->c_second_id;
        } elseif ($team->id == $week->c_second_id) {
            $opponent_team_id = $week->c_first_id;
        }

        if (! $opponent_team_id) {
            return Player::where('team_id', $opponent_team_id)->where('position', $player->position)->first();
        }

        return $week->playerFor($opponent_team_id, $player->position);
    }
}
