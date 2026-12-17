<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * User activity leaderboards, one tab per ranking.
 */
class StatisticsController extends Controller
{
    public function index(Request $request): View
    {
        $metric = in_array($request->metric, User::LEADERBOARD_METRICS, true) ? $request->metric : User::METRIC_ACTIVITY;

        $totals = User::activityTotals();
        $users = User::leaderboard($metric)->paginate(15)->withQueryString();

        return view('admin.statistics.index', compact('metric', 'totals', 'users'));
    }
}
