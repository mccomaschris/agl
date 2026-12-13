<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the columns pages look rows up by. Indexes only speed up reads; no data changes.
     *
     * @var array<string, list<list<string>>>
     */
    private array $indexes = [
        'scores' => [['player_id', 'score_type'], ['foreign_key', 'score_type']],
        'players' => [['team_id', 'position'], ['year_id']],
        'weeks' => [['year_id']],
        'teams' => [['year_id']],
        'weekly_winner' => [['week_id'], ['player_id']],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as $columns) {
                    $blueprint->index($columns);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as $columns) {
                    $blueprint->dropIndex($columns);
                }
            });
        }
    }
};
