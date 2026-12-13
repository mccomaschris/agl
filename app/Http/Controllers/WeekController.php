<?php

namespace App\Http\Controllers;

use App\Models\Week;
use App\Models\Year;
use Carbon\Carbon;
use Illuminate\View\View;

class WeekController extends Controller
{
    public function show(Year $year): View
    {
        $weeks = Week::where('year_id', $year->id)
            ->where('week_date', '>', Carbon::yesterday())->get();

        Week::loadMatchupTeams($weeks);

        return view('weeks.show', compact('year', 'weeks'));
    }
}
