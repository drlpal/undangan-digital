<?php

namespace App\Filament\Resources\Invitations\RelationManagers;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestsRelationManager extends RelationManager
{
    protected static string $relationship = 'guests';

    protected static ?string $title = 'Daftar Tamu (Guest Lock)';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('guest_name')
                    ->label('Nama Tamu')
                    ->required()
                    ->maxLength(120),

                TextInput::make('max_pax')
                    ->label('Maksimal Tamu (Pax)')
                    ->numeric()
                    ->integer()
                    ->required()
                    ->default(2)
                    ->minValue(1)
                    ->maxValue(50),

                Select::make('allowed_sessions')
                    ->label('Sesi yang Diizinkan')
                    ->multiple()
                    ->options(fn (): array => $this->getSessionOptions())
                    ->nullable()
                    ->columnSpanFull()
                    ->helperText('Kosongkan untuk mengizinkan semua sesi acara.'),

                TextInput::make('token')
                    ->label('Token Akses Tamu')
                    ->default(fn (): string => $this->generateUniqueToken())
                    ->maxLength(24)
                    ->readOnly()
                    ->dehydrated(true)
                    ->suffixAction(
                        Action::make('regenerateToken')
                            ->label('Buat Token Baru')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->action(fn (Set $set) => $set('token', $this->generateUniqueToken()))
                    )
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('guest_name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('guest_name')
                    ->label('Nama Tamu')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('token')
                    ->label('Token')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Token tamu disalin!')
                    ->fontFamily(FontFamily::Mono),

                TextColumn::make('allowed_sessions')
                    ->label('Sesi Diizinkan')
                    ->badge()
                    ->placeholder('Semua sesi'),

                TextColumn::make('max_pax')
                    ->label('Maks Pax')
                    ->sortable()
                    ->suffix(' org'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Tamu'),

                Action::make('bulkImportGuests')
                    ->label('Impor Daftar Nama Massal')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('gray')
                    ->schema([
                        Textarea::make('names')
                            ->label('Daftar Nama Tamu (1 nama per baris)')
                            ->required()
                            ->rows(8)
                            ->placeholder("Bapak Andi Wijaya & Keluarga\nDimas Saputra\nRina Kartika"),

                        TextInput::make('max_pax')
                            ->label('Maksimal Tamu (Pax)')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->default(2)
                            ->minValue(1)
                            ->maxValue(50),

                        Select::make('allowed_sessions')
                            ->label('Sesi yang Diizinkan')
                            ->multiple()
                            ->options(fn (): array => $this->getSessionOptions())
                            ->nullable()
                            ->helperText('Kosongkan untuk mengizinkan semua sesi acara.'),

                        Toggle::make('skip_duplicates')
                            ->label('Lewati nama yang sudah ada')
                            ->default(true),
                    ])
                    ->action(function (array $data): void {
                        /** @var Invitation $invitation */
                        $invitation = $this->getOwnerRecord();

                        $rawLines = preg_split('/\r\n|\r|\n/', (string) ($data['names'] ?? '')) ?: [];
                        $skipDuplicates = (bool) ($data['skip_duplicates'] ?? true);
                        $maxPax = (int) ($data['max_pax'] ?? 2);
                        $allowedSessions = is_array($data['allowed_sessions'] ?? null) && $data['allowed_sessions'] !== []
                            ? array_values($data['allowed_sessions'])
                            : null;

                        $existingNames = $skipDuplicates
                            ? $invitation->guests()
                                ->pluck('guest_name')
                                ->map(fn (string $name): string => Str::lower(trim($name)))
                                ->flip()
                                ->all()
                            : [];

                        $seenNames = $existingNames;
                        $imported = 0;
                        $skipped = 0;

                        DB::transaction(function () use (
                            $invitation,
                            $rawLines,
                            $skipDuplicates,
                            $maxPax,
                            $allowedSessions,
                            &$seenNames,
                            &$imported,
                            &$skipped,
                        ): void {
                            foreach ($rawLines as $line) {
                                $guestName = Str::limit(trim($line), 120, '');

                                if ($guestName === '') {
                                    continue;
                                }

                                $normalizedName = Str::lower($guestName);

                                if ($skipDuplicates && array_key_exists($normalizedName, $seenNames)) {
                                    $skipped++;

                                    continue;
                                }

                                $invitation->guests()->create([
                                    'token' => $this->generateUniqueToken(),
                                    'guest_name' => $guestName,
                                    'allowed_sessions' => $allowedSessions,
                                    'max_pax' => $maxPax,
                                ]);

                                $seenNames[$normalizedName] = true;
                                $imported++;
                            }
                        });

                        Notification::make()
                            ->title('Impor tamu selesai')
                            ->body("{$imported} tamu berhasil diimpor, {$skipped} duplikat dilewati.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private function getSessionOptions(): array
    {
        /** @var Invitation $invitation */
        $invitation = $this->getOwnerRecord();

        return $invitation->events()
            ->orderBy('sort_order')
            ->pluck('event_name', 'session_key')
            ->all();
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(24);
        } while (InvitationGuest::query()->where('token', $token)->exists());

        return $token;
    }
}
