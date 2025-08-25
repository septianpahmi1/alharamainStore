<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Transactions;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Card::make('Revenue', 'Rp ' . number_format(Transactions::sum('total_amount'), 0, ',', '.')),

            Card::make('New customers', User::whereMonth('created_at', now()->month)->count()),

            Card::make('New orders', Transactions::whereMonth('created_at', now()->month)->count()),
        ];
    }
}
