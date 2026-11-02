<?php

declare(strict_types=1);

namespace App\Services\Contracts;

interface DashboardServiceInterface
{
    public function summary(): array;

    public function ordersByProject(): array;

    public function shipmentStatus(): array;

    public function dailyOrders(): array;

    public function dailyShipments(): array;

    public function birthdayAlerts(int $leadDays = 6): array;

    public function actionRequiredAlerts(): array;
}
