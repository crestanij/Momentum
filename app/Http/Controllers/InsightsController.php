<?php

namespace App\Http\Controllers;

use App\Services\InsightsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InsightsController extends Controller
{
    public function __invoke(Request $request, InsightsService $insightsService): Response
    {
        $days = $request->integer('days', 30);
        if (! in_array($days, [14, 30, 90], true)) {
            $days = 30;
        }

        return Inertia::render('Insights', $insightsService->buildInsights($request->user(), $days));
    }
}
