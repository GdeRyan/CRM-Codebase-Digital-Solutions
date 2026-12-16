<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricsService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menampilkan dashboard.
 * Data dihitung oleh DashboardMetricsService.
 */
class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan bisnis.
     */
    public function __invoke(DashboardMetricsService $metrics): Response
    {
        return Inertia::render('Dashboard', $metrics->metrics());
    }
}
