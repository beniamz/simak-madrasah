<?php

namespace App\Filament\Resources;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Filament\Resources\StudentResource\Pages;
use App\Filament\Resources\StudentResource\RelationManagers;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentPlacementService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Data Siswa';

    protected static ?string $modelLabel = 'Siswa';

    protected static ?string $pluralModelLabel = 'Data Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::GraduationCap;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Utama Siswa')
                ->columns(2)
                ->schema([
                    TextInput::make('nis')
                        ->label('NIS (Nomor Induk Siswa)')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(30)
                        ->helperText('Identitas internal unik sesuai kebijakan madrasah.'),
                    TextInput::make('nisn')
                        ->label('NISN')
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('full_name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    Select::make('gender')
                        ->label('Jenis Kelamin')
                        ->options(Gender::options())
                        ->required(),
                    TextInput::make('birth_place')
                        ->label('Tempat Lahir')
                        ->maxLength(100),
                    DatePicker::make('birth_date')
                        ->label('Tanggal Lahir')
                        ->displayFormat('d-m-Y'),
                    TextInput::make('phone')
                        ->label('Nomor Telepon')
                        ->tel()
                        ->maxLength(30),
                    DatePicker::make('enrollment_date')
                        ->label('Tanggal Masuk')
                        ->displayFormat('d-m-Y')
                        ->default(now()),
                    Select::make('status')
                        ->label('Status Siswa')
                        ->options(StudentStatus::options())
                        ->default(StudentStatus::Active->value)
                        ->required(),
                    FileUpload::make('photo_path')
                        ->label('Foto Siswa (Opsional)')
                        ->disk('public')
                        ->directory('students/photos')
                        ->image()
                        ->maxSize(2048),
                    Textarea::make('address')
                        ->label('Alamat Lengkap')
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Penempatan Kelas Awal (Opsional)')
                ->description('Isi jika siswa langsung ditempatkan pada kelas dan tahun ajaran tertentu saat pendaftaran.')
                ->columns(2)
                ->visibleOn('create')
                ->schema([
                    Select::make('initial_academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->searchable(),
                    Select::make('initial_class_id')
                        ->label('Kelas')
                        ->options(fn (): array => SchoolClass::query()->where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                        ->searchable(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profil Siswa')
                ->columns(3)
                ->schema([
                    ImageEntry::make('photo_path')
                        ->label('Foto')
                        ->disk('public')
                        ->circular()
                        ->defaultImageUrl(fn (): string => ''),
                    TextEntry::make('nis')
                        ->label('NIS')
                        ->badge()
                        ->color('primary'),
                    TextEntry::make('nisn')
                        ->label('NISN')
                        ->default('-'),
                    TextEntry::make('full_name')
                        ->label('Nama Lengkap'),
                    TextEntry::make('gender')
                        ->label('Jenis Kelamin')
                        ->formatStateUsing(fn (?Gender $state): string => $state?->label() ?? '-'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (?StudentStatus $state): string => $state?->label() ?? '-')
                        ->color(fn (?StudentStatus $state): string => $state?->color() ?? 'gray'),
                    TextEntry::make('birth_place')
                        ->label('Tempat Lahir')
                        ->default('-'),
                    TextEntry::make('birth_date')
                        ->label('Tanggal Lahir')
                        ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('enrollment_date')
                        ->label('Tanggal Masuk')
                        ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('phone')
                        ->label('Telepon')
                        ->default('-'),
                    TextEntry::make('activeEnrollment.schoolClass.name')
                        ->label('Kelas Aktif')
                        ->default('Belum Ditempatkan'),
                    TextEntry::make('activeEnrollment.academicYear.name')
                        ->label('Tahun Ajaran Aktif')
                        ->default('-'),
                    TextEntry::make('address')
                        ->label('Alamat')
                        ->default('-')
                        ->columnSpanFull(),
                    TextEntry::make('notes')
                        ->label('Catatan')
                        ->default('-')
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['activeEnrollment.schoolClass', 'activeEnrollment.academicYear']))
            ->emptyStateHeading('Belum ada data siswa')
            ->emptyStateDescription('Tambahkan siswa secara manual atau impor melalui berkas Excel.')
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nisn')
                    ->label('NISN')
                    ->searchable()
                    ->default('-')
                    ->toggleable(),
                TextColumn::make('full_name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label('JK')
                    ->formatStateUsing(fn (?Gender $state): string => $state?->value ?? '-'),
                TextColumn::make('activeEnrollment.schoolClass.name')
                    ->label('Kelas Aktif')
                    ->badge()
                    ->color('info')
                    ->default('Belum Ada'),
                TextColumn::make('activeEnrollment.academicYear.name')
                    ->label('Tahun Ajaran')
                    ->default('-')
                    ->toggleable(),
                TextColumn::make('enrollment_date')
                    ->label('Tgl Masuk')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?StudentStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?StudentStatus $state): string => $state?->color() ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Siswa')
                    ->options(StudentStatus::options()),
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(fn (): array => SchoolClass::query()->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('enrollments', fn (Builder $q) => $q->where('class_id', $data['value']));
                    }),
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('enrollments', fn (Builder $q) => $q->where('academic_year_id', $data['value']));
                    }),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()->label('Ubah'),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->icon(Lucide::UserX)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Nonaktifkan Siswa?')
                    ->modalDescription('Status siswa akan diubah menjadi Nonaktif tanpa menghapus riwayat kelas atau keuangan.')
                    ->visible(fn (Student $record): bool => $record->status === StudentStatus::Active && auth()->user()?->can('update', $record))
                    ->action(function (Student $record): void {
                        $record->update(['status' => StudentStatus::Inactive->value]);
                        Notification::make()
                            ->title("Siswa {$record->full_name} telah dinonaktifkan")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ])
            ->toolbarActions([
                BulkAction::make('promote')
                    ->label('Naik Kelas Massal')
                    ->icon(Lucide::ArrowUpCircle)
                    ->color('info')
                    ->visible(fn (): bool => auth()->user()?->can('create', Student::class) ?? false)
                    ->schema([
                        Select::make('from_academic_year_id')
                            ->label('Dari Tahun Ajaran')
                            ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                            ->required(),
                        Select::make('to_academic_year_id')
                            ->label('Ke Tahun Ajaran')
                            ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                            ->required()
                            ->different('from_academic_year_id'),
                        Select::make('target_class_id')
                            ->label('Kelas Tujuan')
                            ->options(fn (): array => SchoolClass::query()->where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data, StudentPlacementService $placementService): void {
                        $fromYear = AcademicYear::query()->findOrFail($data['from_academic_year_id']);
                        $toYear = AcademicYear::query()->findOrFail($data['to_academic_year_id']);
                        $targetClass = SchoolClass::query()->findOrFail($data['target_class_id']);

                        $promoted = $placementService->promoteStudents($records, $fromYear, $toYear, $targetClass);

                        Notification::make()
                            ->title("{$promoted->count()} siswa berhasil dinaikkan ke {$targetClass->name} ({$toYear->name})")
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('full_name');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\EnrollmentsRelationManager::class,
            RelationManagers\ParentsRelationManager::class,
        ];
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
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'view' => Pages\ViewStudent::route('/{record}'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
