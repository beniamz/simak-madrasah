<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SemesterResource\Pages;
use App\Models\Semester;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SemesterResource extends Resource
{
    protected static ?string $model = Semester::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Semester';

    protected static ?string $modelLabel = 'Semester';

    protected static ?string $pluralModelLabel = 'Semester';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::CalendarDays;

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Semester')
                ->columns(2)
                ->schema([
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->relationship('academicYear', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('code')
                        ->label('Kode Semester')
                        ->options([
                            '1' => '1 — Ganjil',
                            '2' => '2 — Genap',
                        ])
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn ($state, callable $set) => $set('name', $state === '2' ? 'Genap' : 'Ganjil')),
                    TextInput::make('name')
                        ->label('Nama Semester')
                        ->required()
                        ->maxLength(50),
                    Toggle::make('is_active')
                        ->label('Semester Aktif')
                        ->inline(false),
                    DatePicker::make('start_date')
                        ->label('Tanggal Mulai')
                        ->displayFormat('d-m-Y')
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('Tanggal Selesai')
                        ->displayFormat('d-m-Y')
                        ->after('start_date')
                        ->required(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada data semester')
            ->emptyStateDescription('Tambahkan semester Ganjil dan Genap pada tahun ajaran terkait.')
            ->columns([
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Semester')
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge(),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name'),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon(Lucide::CheckCircle2)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Semester $record): bool => ! $record->is_active && auth()->user()?->can('update', $record))
                    ->action(function (Semester $record): void {
                        $record->activate();
                        Notification::make()
                            ->title("Semester {$record->name} berhasil diaktifkan")
                            ->success()
                            ->send();
                    }),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSemesters::route('/'),
            'create' => Pages\CreateSemester::route('/create'),
            'edit' => Pages\EditSemester::route('/{record}/edit'),
        ];
    }
}
