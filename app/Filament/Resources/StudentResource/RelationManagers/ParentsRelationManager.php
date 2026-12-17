<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Enums\GuardianRelationship;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ParentsRelationManager extends RelationManager
{
    protected static string $relationship = 'parents';

    protected static ?string $title = 'Orang Tua / Wali Terhubung';

    protected static ?string $modelLabel = 'Wali Siswa';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('relationship')
                ->label('Hubungan dengan Siswa')
                ->options(GuardianRelationship::options())
                ->required(),
            Toggle::make('is_primary')
                ->label('Wali Utama'),
            Toggle::make('can_access_portal')
                ->label('Izinkan Akses Portal Orang Tua')
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->emptyStateHeading('Belum ada wali terhubung')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Wali')
                    ->searchable(),
                TextColumn::make('pivot.relationship')
                    ->label('Hubungan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => GuardianRelationship::tryFrom((string) $state)?->label() ?? (string) $state),
                TextColumn::make('phone')
                    ->label('Nomor HP'),
                IconColumn::make('pivot.is_primary')
                    ->label('Utama')
                    ->boolean(),
                IconColumn::make('pivot.can_access_portal')
                    ->label('Izin Portal')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Hubungkan Wali')
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()->label('Pilih Orang Tua / Wali'),
                        Select::make('relationship')
                            ->label('Hubungan dengan Siswa')
                            ->options(GuardianRelationship::options())
                            ->default(GuardianRelationship::Guardian->value)
                            ->required(),
                        Toggle::make('is_primary')
                            ->label('Wali Utama')
                            ->default(false),
                        Toggle::make('can_access_portal')
                            ->label('Izinkan Akses Portal Orang Tua')
                            ->default(true),
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah Izin'),
                DetachAction::make()->label('Lepas'),
            ]);
    }
}
