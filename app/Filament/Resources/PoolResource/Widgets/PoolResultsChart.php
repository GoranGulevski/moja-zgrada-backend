<?php

namespace App\Filament\Resources\PoolResource\Widgets;

use App\Models\Pool;
use Filament\Widgets\ChartWidget;

class PoolResultsChart extends ChartWidget
{
    protected static ?string $heading = 'Резултати од гласањето';

    public ?Pool $record = null;

    protected function getData(): array
    {
        if (!$this->record) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $options = $this->record->options()->withCount('votes')->get();

        return [
            'datasets' => [
                [
                    'label' => 'Број на гласови',
                    'data' => $options->pluck('votes_count')->toArray(),
                    'backgroundColor' => [
                        '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4',
                    ],
                ],
            ],
            'labels' => $options->pluck('option_text')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'pie'; // Може и 'pie' ако сакаш
    }
}
