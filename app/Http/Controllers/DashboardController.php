<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __construct(private readonly DashboardServiceInterface $dashboard)
    {
    }

    public function __invoke(): View
    {
        return view('dashboard', [
            'summary' => $this->dashboard->summary(),
            'ordersByProject' => $this->dashboard->ordersByProject(),
            'shipmentStatus' => $this->dashboard->shipmentStatus(),
            'dailyOrders' => $this->dashboard->dailyOrders(),
            'dailyShipments' => $this->dashboard->dailyShipments(),
            'recentActivities' => ActivityLog::query()->with('user')->latest()->limit(8)->get(),
        ]);
    }
}
