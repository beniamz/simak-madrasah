<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Support\Formatters;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

class RecentAuditLogsWidget extends TableWidget
{
    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::KepalaMadrasah->value,
            UserRole::Bendahara->value,
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AuditLog::query()->latest('created_at')->limit(8),
            )
            ->heading('Aktivitas Pengguna Terbaru')
            ->description('Jejak aktivitas autentikasi dan perubahan data sistem.')
            ->emptyStateHeading('Belum ada catatan aktivitas')
            ->emptyStateDescription('Aktivitas pengguna akan tercatat secara otomatis di sini.')
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->formatStateUsing(fn ($state): string => Formatters::dateTime($state)),
                TextColumn::make('user_name')
                    ->label('Pengguna')
                    ->default('Sistem / Tamu'),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'failed') || str_contains($state, 'blocked') || str_contains($state, 'deleted') => 'danger',
                        str_contains($state, 'login') => 'success',
                        str_contains($state, 'updated') => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->wrap(),
                TextColumn::make('ip_address')
                    ->label('IP Address')
                    ->default('-'),
            ]);
    }
}
