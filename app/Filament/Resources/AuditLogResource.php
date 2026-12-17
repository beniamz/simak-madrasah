<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?string $pluralModelLabel = 'Audit Log';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ScrollText;

    protected static ?int $navigationSort = 7;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Jejak Audit')
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')
                        ->label('Waktu Kejadian')
                        ->formatStateUsing(fn ($state): string => Formatters::dateTime($state)),
                    TextEntry::make('user_name')
                        ->label('Pengguna')
                        ->default('Sistem / Tamu'),
                    TextEntry::make('action')
                        ->label('Aksi')
                        ->badge(),
                    TextEntry::make('ip_address')
                        ->label('IP Address')
                        ->default('-'),
                    TextEntry::make('description')
                        ->label('Deskripsi Aktivitas')
                        ->columnSpanFull(),
                    TextEntry::make('reason')
                        ->label('Alasan Perubahan')
                        ->default('-')
                        ->columnSpanFull(),
                    TextEntry::make('old_values')
                        ->label('Nilai Sebelum Perubahan')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-')
                        ->columnSpanFull(),
                    TextEntry::make('new_values')
                        ->label('Nilai Sesudah Perubahan')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-')
                        ->columnSpanFull(),
                    TextEntry::make('user_agent')
                        ->label('Perangkat / Browser')
                        ->default('-')
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada catatan audit')
            ->emptyStateDescription('Seluruh aktivitas login, perubahan data, dan transaksi akan tercatat otomatis.')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->formatStateUsing(fn ($state): string => Formatters::dateTime($state))
                    ->sortable(),
                TextColumn::make('user_name')
                    ->label('Pengguna')
                    ->searchable()
                    ->default('Sistem / Tamu'),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'failed') || str_contains($state, 'blocked') || str_contains($state, 'deleted') => 'danger',
                        str_contains($state, 'login') => 'success',
                        str_contains($state, 'updated') => 'warning',
                        default => 'info',
                    })
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->default('-'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Jenis Aksi')
                    ->options(fn (): array => AuditLog::query()
                        ->select('action')
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action', 'action')
                        ->toArray()),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
            'view' => Pages\ViewAuditLog::route('/{record}'),
        ];
    }
}
