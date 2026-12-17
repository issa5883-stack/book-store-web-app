<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeaderboardUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * User activity statistics for administrators.
 */
class StatisticsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => User::activityTotals()]);
    }

    public function leaderboard(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'metric' => ['nullable', Rule::in(User::LEADERBOARD_METRICS)],
        ]);

        $metric = $request->input('metric') ?? User::METRIC_ACTIVITY;

        return LeaderboardUserResource::collection(User::leaderboard($metric)->paginate(15)->withQueryString())
            ->additional(['metric' => $metric]);
    }
}
