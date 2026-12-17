<?php

namespace App\Filament\Pages;

use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard Utama';

    protected static ?string $title = 'Dashboard Utama';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::LayoutDashboard;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Ringkasan sistem informasi administrasi dan keuangan madrasah.';
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }
}
