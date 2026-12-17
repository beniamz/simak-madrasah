<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Support\Formatters;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $title = 'Riwayat Penempatan Kelas';

    protected static ?string $modelLabel = 'Penempatan Kelas';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_year_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                ->required(),
            Select::make('class_id')
                ->label('Kelas')
                ->options(fn (): array => SchoolClass::query()->where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                ->required(),
            TextInput::make('roll_number')
                ->label('Nomor Absen (Opsional)')
                ->maxLength(20),
            Select::make('status')
                ->label('Status Penempatan')
                ->options(EnrollmentStatus::options())
                ->default(EnrollmentStatus::Active->value)
                ->required(),
            DatePicker::make('enrolled_at')
                ->label('Tanggal Penempatan')
                ->displayFormat('d-m-Y')
                ->default(now())
                ->required(),
            Textarea::make('notes')
                ->label('Catatan')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada riwayat kelas')
            ->columns([
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('schoolClass.name')
                    ->label('Kelas')
                    ->badge()
                    ->color('info'),
                TextColumn::make('roll_number')
                    ->label('No. Absen')
                    ->default('-'),
                TextColumn::make('enrolled_at')
                    ->label('Tgl Penempatan')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?EnrollmentStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?EnrollmentStatus $state): string => $state?->color() ?? 'gray'),
            ])
            ->headerActions([
                CreateAction::make()->label('Tempatkan di Kelas'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ]);
    }
}
