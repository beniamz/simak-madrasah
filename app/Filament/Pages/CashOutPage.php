<?php

namespace App\Filament\Pages;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Models\CashTransaction;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CashOutPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Kas Keluar';

    protected static ?string $title = 'Daftar Kas Keluar';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ArrowUpRight;

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', CashTransaction::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                CashTransaction::query()
                    ->where('direction', CashDirection::Out->value)
                    ->where('status', 'posted')
                    ->with(['cashAccount', 'creator']),
            )
            ->emptyStateHeading('Belum ada catatan kas keluar')
            ->columns([
                TextColumn::make('transaction_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state))->sortable(),
                TextColumn::make('reference_code')->label('Kode Referensi')->searchable(),
                TextColumn::make('cashAccount.name')->label('Akun Kas')->badge()->color('info'),
                TextColumn::make('source_type')->label('Jenis Keluar')->formatStateUsing(fn (?CashSourceType $state): string => $state?->label() ?? '-'),
                TextColumn::make('description')->label('Keterangan')->searchable()->wrap(),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state))->color('danger'),
                TextColumn::make('creator.name')->label('Petugas')->default('-'),
            ])
            ->filters([
                SelectFilter::make('cash_account_id')
                    ->label('Akun Kas')
                    ->relationship('cashAccount', 'name'),
            ])
            ->defaultSort('id', 'desc');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
