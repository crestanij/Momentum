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
        return Inertia::render('Insights', $insightsService->buildInsights($request->user()));
    }
}
