<?php

namespace App\Filament\Resources\ParentProfileResource\RelationManagers;

use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Models\Student;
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

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $title = 'Daftar Anak / Siswa Terhubung';

    protected static ?string $modelLabel = 'Siswa';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('relationship')
                ->label('Hubungan')
                ->options(GuardianRelationship::options())
                ->required(),
            Toggle::make('is_primary')
                ->label('Wali Utama'),
            Toggle::make('can_access_portal')
                ->label('Izinkan Akses Portal')
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('full_name')
            ->emptyStateHeading('Belum ada siswa terhubung')
            ->columns([
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('full_name')
                    ->label('Nama Siswa')
                    ->searchable(),
                TextColumn::make('pivot.relationship')
                    ->label('Hubungan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => GuardianRelationship::tryFrom((string) $state)?->label() ?? (string) $state),
                TextColumn::make('status')
                    ->label('Status Siswa')
                    ->badge()
                    ->formatStateUsing(fn (?StudentStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?StudentStatus $state): string => $state?->color() ?? 'gray'),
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
                    ->label('Hubungkan Siswa')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn ($query) => $query->orderBy('full_name'))
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->label('Pilih Siswa')
                            ->getOptionLabelFromRecordUsing(fn (Student $record): string => "{$record->nis} — {$record->full_name}"),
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
