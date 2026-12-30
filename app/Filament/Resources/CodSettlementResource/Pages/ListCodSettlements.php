<?php

namespace App\Filament\Resources\CodSettlementResource\Pages;

use App\Filament\Resources\CodSettlementResource\CodSettlementResource;
use App\Models\Order;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCodSettlements extends ListRecords
{
    protected static string $resource = CodSettlementResource::class;

    public function getSubheading(): ?string
    {
        $codBase = Order::query()->where(function ($q) {
            $q->where('payment_method', 'like', '%Cash on Delivery%')
                ->orWhere('payment_method', 'COD');
        });

        $pendingTotal = (float) (clone $codBase)
            ->where('payment_status', '!=', 'Paid')
            ->where('status', '!=', 'Cancelled')
            ->sum('total_amount');

        $confirmedTotal = (float) (clone $codBase)
            ->where('payment_status', 'Paid')
            ->sum('total_amount');

        $byCourier = (clone $codBase)
            ->where('payment_status', '!=', 'Paid')
            ->where('status', '!=', 'Cancelled')
            ->selectRaw("COALESCE(NULLIF(courier_name, ''), 'Unassigned') as cname, SUM(total_amount) as amt")
            ->groupBy('cname')
            ->pluck('amt', 'cname')
            ->map(fn ($amt, $name) => "{$name}: Rs. " . number_format((float) $amt, 2))
            ->implode(' | ');

        $summary = 'Pending COD Receivable: Rs. ' . number_format($pendingTotal, 2)
            . '  |  Confirmed COD Collected: Rs. ' . number_format($confirmedTotal, 2);

        return $byCourier ? "{$summary}  —  [Pending by Courier: {$byCourier}]" : $summary;
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All COD Orders'),
            'pending' => Tab::make('Pending Collection')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', '!=', 'Paid')->where('status', '!=', 'Cancelled')),
            'collected' => Tab::make('Confirmed (Paid)')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', 'Paid')),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Cancelled')),
        ];
    }
}
