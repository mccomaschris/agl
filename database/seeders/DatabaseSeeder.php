<?php

namespace Database\Seeders;

use App\Jobs\UpdateHandicaps;
use App\Jobs\UpdatePlayerStats;
use App\Jobs\UpdateRoundStats;
use App\Models\Player;
use App\Models\Score;
use App\Models\User;
use App\Models\Waitlist;
use App\Models\Week;
use App\Models\Year;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Team pairings for each round of a six-team round robin, as [A, B, C] matchups of team indexes.
     *
     * @var list<list<array{int, int}>>
     */
    private array $rounds = [
        [[0, 5], [1, 4], [2, 3]],
        [[0, 4], [5, 3], [1, 2]],
        [[0, 3], [4, 2], [5, 1]],
        [[0, 2], [3, 1], [4, 5]],
        [[0, 1], [2, 5], [3, 4]],
    ];

    /**
     * Seed a fake active season: an admin, six teams of four players, ten weekly matchups,
     * scores for the weeks already played, and a short waitlist.
     */
    public function run(): void
    {
        User::factory()->create([
            'username' => 'admin',
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'admin' => true,
        ]);

        $startDate = now()->subWeeks(6)->startOfDay();
        $year = Year::factory()->create([
            'name' => (string) now()->year,
            'active' => true,
            'start_date' => $startDate->toDateString(),
        ]);
        $teams = $year->teams()->orderBy('id')->get();

        foreach ($teams as $team) {
            foreach (range(1, 4) as $position) {
                $player = Player::factory()->create([
                    'year_id' => $year->id,
                    'team_id' => $team->id,
                    'position' => $position,
                ]);
                Score::create(['player_id' => $player->id, 'score_type' => 'season_avg', 'foreign_key' => $year->id]);
            }
        }

        $players = $year->players()->get();

        foreach (range(1, 10) as $order) {
            $round = $this->rounds[($order - 1) % count($this->rounds)];
            $weekDate = $startDate->copy()->addWeeks($order - 1);

            $week = Week::factory()->create([
                'year_id' => $year->id,
                'week_order' => $order,
                'week_date' => $weekDate->toDateString(),
                'a_first_id' => $teams[$round[0][0]]->id,
                'a_second_id' => $teams[$round[0][1]]->id,
                'b_first_id' => $teams[$round[1][0]]->id,
                'b_second_id' => $teams[$round[1][1]]->id,
                'c_first_id' => $teams[$round[2][0]]->id,
                'c_second_id' => $teams[$round[2][1]]->id,
            ]);

            if ($weekDate->isBefore(today())) {
                foreach ($round as [$firstTeam, $secondTeam]) {
                    foreach (range(1, 4) as $position) {
                        $points = fake()->numberBetween(0, 2);
                        $this->score($players, $teams[$firstTeam]->id, $position, $week, $points);
                        $this->score($players, $teams[$secondTeam]->id, $position, $week, 2 - $points);
                    }
                }
            }
        }

        foreach ($players as $player) {
            UpdatePlayerStats::dispatchSync($player);
            UpdateHandicaps::dispatchSync($player);
        }

        foreach (range(1, 3) as $order) {
            Waitlist::create([
                'user_id' => User::factory()->create()->id,
                'name' => fake()->name(),
                'projected_hc' => (string) fake()->numberBetween(5, 15),
                'order' => $order,
            ]);
        }
    }

    /**
     * Record a weekly score for the player at a team position, worth 2 points for a win, 1 for a tie, and 0 for a loss.
     *
     * @param  Collection<int, Player>  $players
     */
    private function score(Collection $players, int $teamId, int $position, Week $week, int $points): void
    {
        $player = $players->first(fn (Player $player) => $player->team_id === $teamId && $player->position === $position);

        UpdateRoundStats::dispatchSync(Score::factory()->create([
            'player_id' => $player->id,
            'foreign_key' => $week->id,
            'points' => $points,
        ]));
    }
}
