<?php

namespace App\Http\Controllers;

use App\Services\KpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KPIAnalyticsController extends Controller
{
    protected $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    /**
     * GET /api/kpis?date=YYYY-MM-DD
     */
    public function getKpis(Request $request): JsonResponse
    {
        $date = $request->input('date', now()->toDateString());
        $kpis = $this->kpiService->getDailyKpis($date);

        return response()->json([
            'date' => $date,
            'kpis' => $kpis
        ]);
    }

    /**
     * GET /api/leaderboard
     */
    public function getLeaderboard(): JsonResponse
    {
        $rawLeaderboard = $this->kpiService->getLeaderboard(10);

        if (!is_array($rawLeaderboard) || empty($rawLeaderboard)) {
            return response()->json(['leaderboard' => []]);
        }


        $formattedLeaderboard = [];

        foreach ($rawLeaderboard as $customerId => $revenue) {
            $formattedLeaderboard[] = [
                'customer_id' => (int) $customerId,
                'revenue' => (float) $revenue,
            ];
        }


        return response()->json([
            'leaderboard' => $formattedLeaderboard
        ]);
    }
}
