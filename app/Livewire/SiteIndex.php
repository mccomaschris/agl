<?php

namespace App\Livewire;

use App\Models\Alert;
use App\Models\Score;
use App\Models\Week;
use App\Models\Year;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

class SiteIndex extends Component
{
    #[Computed]
    public function activeYear(): ?Year
    {
        return Year::where('active', 1)->first();
    }

    #[Computed]
    public function lastWeek(): ?Week
    {
        return Week::where('year_id', $this->activeYear->id)->where('week_date', '<', Carbon::today())->orderBy('week_date', 'desc')->first();
    }

    #[Computed]
    public function weekUpdated()
    {
        return Score::where('score_type', 'weekly_score')->where('gross', '>', 0)->where('foreign_key', $this->lastWeek->id)->count();
    }

    public function render()
    {
        $year = $this->activeYear;
        $week = Week::where('year_id', $year->id)->where('week_date', '>', Carbon::yesterday())->first();

        if ($week) {
            Week::loadMatchupTeams([$week]);
        }

        return view('livewire.site-index', [
            'year' => $year,
            'week' => $week,
            'last_week' => $this->lastWeek,
            'alerts' => Alert::where('active', true)->latest()->get(),
        ]);
    }
}
