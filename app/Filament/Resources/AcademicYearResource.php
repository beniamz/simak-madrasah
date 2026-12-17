<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AcademicYearResource\Pages;
use App\Models\AcademicYear;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Tahun Ajaran';

    protected static ?string $modelLabel = 'Tahun Ajaran';

    protected static ?string $pluralModelLabel = 'Tahun Ajaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::CalendarRange;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Tahun Ajaran')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Tahun Ajaran')
                        ->placeholder('2026/2027')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50),
                    Toggle::make('is_active')
                        ->label('Tahun Ajaran Aktif')
                        ->helperText('Jika diaktifkan, tahun ajaran lain akan dinonaktifkan otomatis saat disimpan.')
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
            ->emptyStateHeading('Belum ada tahun ajaran')
            ->emptyStateDescription('Tambahkan tahun ajaran pertama untuk mulai menempatkan siswa.')
            ->columns([
                TextColumn::make('name')
                    ->label('Tahun Ajaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                TextColumn::make('enrollments_count')
                    ->label('Siswa Terdaftar')
                    ->counts('enrollments')
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon(Lucide::CheckCircle2)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Tahun Ajaran?')
                    ->modalDescription('Tahun ajaran sebelumnya akan otomatis dinonaktifkan tanpa mengubah data keuangan atau riwayat kelas lama.')
                    ->visible(fn (AcademicYear $record): bool => ! $record->is_active && auth()->user()?->can('update', $record))
                    ->action(function (AcademicYear $record): void {
                        $record->activate();
                        Notification::make()
                            ->title("Tahun ajaran {$record->name} berhasil diaktifkan")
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
            'index' => Pages\ListAcademicYears::route('/'),
            'create' => Pages\CreateAcademicYear::route('/create'),
            'edit' => Pages\EditAcademicYear::route('/{record}/edit'),
        ];
    }
}
