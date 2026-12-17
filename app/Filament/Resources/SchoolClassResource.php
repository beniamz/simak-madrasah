<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SchoolClassResource\Pages;
use App\Models\SchoolClass;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SchoolClassResource extends Resource
{
    protected static ?string $model = SchoolClass::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Data Kelas';

    protected static ?string $modelLabel = 'Kelas';

    protected static ?string $pluralModelLabel = 'Data Kelas';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Building2;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Kelas')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Kelas')
                        ->placeholder('VII-A')
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('name')
                        ->label('Nama Kelas')
                        ->placeholder('Kelas VII-A')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('level')
                        ->label('Tingkat')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->required(),
                    TextInput::make('major')
                        ->label('Jurusan / Program (Opsional)')
                        ->placeholder('IPA / IPS / Reguler')
                        ->maxLength(80),
                    TextInput::make('capacity')
                        ->label('Kapasitas Maksimal')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(200),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->inline(false),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada data kelas')
            ->emptyStateDescription('Tambahkan daftar kelas madrasah sebelum menempatkan siswa.')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->default('-')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('level')
                    ->label('Tingkat')
                    ->sortable(),
                TextColumn::make('major')
                    ->label('Program')
                    ->default('-'),
                TextColumn::make('active_students')
                    ->label('Siswa Aktif')
                    ->state(fn (SchoolClass $record): int => $record->activeEnrollmentsCount())
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ])
            ->defaultSort('level');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchoolClasses::route('/'),
            'create' => Pages\CreateSchoolClass::route('/create'),
            'edit' => Pages\EditSchoolClass::route('/{record}/edit'),
        ];
    }
}
