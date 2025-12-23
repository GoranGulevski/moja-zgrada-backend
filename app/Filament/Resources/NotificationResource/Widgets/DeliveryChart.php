<?php

namespace App\Filament\Resources\NotificationResource\Widgets;

use App\Models\Notification;
use Filament\Widgets\BarChartWidget;

class DeliveryChart extends BarChartWidget
{
    protected static ?string $heading = 'Активност на нотификации';

    protected function getData(): array
    {
        $data = Notification::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Број на нотификации',
                    'data' => array_values($data),
                ],
            ],
            'labels' => array_keys($data),
        ];
    }
}
