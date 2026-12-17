<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\ParentProfileResource\Pages;
use App\Filament\Resources\ParentProfileResource\RelationManagers;
use App\Models\ParentProfile;
use App\Models\User;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ParentProfileResource extends Resource
{
    protected static ?string $model = ParentProfile::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $navigationLabel = 'Data Orang Tua/Wali';

    protected static ?string $modelLabel = 'Orang Tua/Wali';

    protected static ?string $pluralModelLabel = 'Data Orang Tua/Wali';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Users;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Orang Tua / Wali')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('nik')
                        ->label('NIK (Opsional)')
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('phone')
                        ->label('Nomor HP / WhatsApp')
                        ->tel()
                        ->required()
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->maxLength(255),
                    TextInput::make('occupation')
                        ->label('Pekerjaan')
                        ->maxLength(100),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->inline(false),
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

            Section::make('Akun Portal Orang Tua')
                ->description('Hubungkan ke akun pengguna ber-role Orang Tua/Wali agar dapat memantau tagihan dan kuitansi anak.')
                ->schema([
                    Select::make('user_id')
                        ->label('Akun Pengguna Portal')
                        ->relationship(
                            name: 'user',
                            titleAttribute: 'email',
                            modifyQueryUsing: fn (Builder $query): Builder => $query->role(UserRole::OrangTua->value),
                        )
                        ->getOptionLabelFromRecordUsing(fn (User $record): string => "{$record->name} ({$record->email})")
                        ->searchable()
                        ->preload()
                        ->unique(ignoreRecord: true)
                        ->helperText('Kosongkan jika ingin membuat akun portal otomatis setelah data wali disimpan.'),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Orang Tua / Wali')
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label('Nama Lengkap'),
                    TextEntry::make('nik')->label('NIK')->default('-'),
                    TextEntry::make('phone')->label('Nomor HP'),
                    TextEntry::make('email')->label('Email')->default('-'),
                    TextEntry::make('occupation')->label('Pekerjaan')->default('-'),
                    IconEntry::make('is_active')->label('Status Aktif')->boolean(),
                    TextEntry::make('user.email')
                        ->label('Akun Portal')
                        ->default('Belum memiliki akun portal'),
                    IconEntry::make('user.is_active')
                        ->label('Status Akun Portal')
                        ->boolean(),
                    TextEntry::make('address')
                        ->label('Alamat')
                        ->default('-')
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user')->withCount('students'))
            ->emptyStateHeading('Belum ada data orang tua/wali')
            ->emptyStateDescription('Tambahkan data orang tua/wali dan hubungkan dengan satu atau beberapa siswa.')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->default('-'),
                TextColumn::make('students_count')
                    ->label('Anak Terhubung')
                    ->badge()
                    ->color('info'),
                TextColumn::make('user.email')
                    ->label('Akun Portal')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'success' : 'gray')
                    ->default('Belum Ada'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
                TernaryFilter::make('has_portal_account')
                    ->label('Akun Portal')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('user_id'),
                        false: fn (Builder $query): Builder => $query->whereNull('user_id'),
                    ),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()->label('Ubah'),
                Action::make('createPortalAccount')
                    ->label('Buat Akun Portal')
                    ->icon(Lucide::KeyRound)
                    ->color('info')
                    ->visible(fn (ParentProfile $record): bool => $record->user_id === null && (auth()->user()?->can('update', $record) ?? false))
                    ->schema(fn (ParentProfile $record): array => [
                        TextInput::make('email')
                            ->label('Email Login Portal')
                            ->email()
                            ->default($record->email)
                            ->required()
                            ->unique(table: 'users', column: 'email'),
                        TextInput::make('password')
                            ->label('Kata Sandi Awal')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (ParentProfile $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $user = User::query()->create([
                                'name' => $record->name,
                                'email' => $data['email'],
                                'phone' => $record->phone,
                                'password' => Hash::make($data['password']),
                                'is_active' => $record->is_active,
                                'email_verified_at' => now(),
                            ]);

                            $user->assignRole(UserRole::OrangTua->value);

                            $record->update([
                                'user_id' => $user->getKey(),
                                'email' => $record->email ?: $data['email'],
                            ]);
                        });

                        Notification::make()
                            ->title("Akun portal untuk {$record->name} berhasil dibuat")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StudentsRelationManager::class,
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
            'index' => Pages\ListParentProfiles::route('/'),
            'create' => Pages\CreateParentProfile::route('/create'),
            'view' => Pages\ViewParentProfile::route('/{record}'),
            'edit' => Pages\EditParentProfile::route('/{record}/edit'),
        ];
    }
}
