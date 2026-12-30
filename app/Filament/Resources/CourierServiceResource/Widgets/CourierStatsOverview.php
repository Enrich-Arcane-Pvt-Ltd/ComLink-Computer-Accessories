<?php

namespace App\Filament\Resources\CourierServiceResource\Widgets;

use App\Filament\Resources\CourierServiceResource\CourierServiceResource;
use App\Filament\Resources\CourierServiceResource\Pages\ListCourierServices;
use App\Models\Order;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CourierStatsOverview extends BaseWidget
{
    use InteractsWithPageTable;

    protected static bool $isLazy = false;

    protected function getTablePage(): string
    {
        return ListCourierServices::class;
    }

    protected function getStats(): array
    {
        $filters = $this->tableFilters ?? [];
        $periodData = $filters['period'] ?? ['range' => 'all_time'];
        $courierId = $filters['id']['value'] ?? null;

        $baseQuery = Order::query()->whereNotNull('courier_service_id');

        if ($courierId) {
            $baseQuery->where('courier_service_id', $courierId);
        }

        CourierServiceResource::applyOrderPeriodScope($baseQuery, $periodData);

        $assignedCount = (clone $baseQuery)->count();
        $completedCount = (clone $baseQuery)->where('status', 'Delivered')->count();
        $inProgressCount = (clone $baseQuery)->whereIn('status', ['Processing', 'Packaging', 'Shipping'])->count();
        $totalValue = (float) (clone $baseQuery)->where('status', '!=', 'Cancelled')->sum('total_amount');

        $completionRate = $assignedCount > 0
            ? round(($completedCount / $assignedCount) * 100, 1)
            : 0;

        return [
            Stat::make('Assigned Orders', number_format($assignedCount))
                ->description('Total orders assigned to courier(s)')
                ->icon('heroicon-o-truck')
                ->color('info'),

            Stat::make('Completed (Delivered)', number_format($completedCount))
                ->description("{$completionRate}% delivery completion")
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('In Progress', number_format($inProgressCount))
                ->description('Processing / Packaging / Shipping')
                ->icon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Total Order Value', 'Rs. ' . number_format($totalValue, 2))
                ->description('Excluding cancelled orders')
                ->icon('heroicon-o-banknotes')
                ->color('primary'),
        ];
    }
}
