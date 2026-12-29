<?php

namespace App\Filament\Resources\Invitations\RelationManagers;

use App\Models\Invitation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'Jadwal Acara';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedCalendarDays;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('event_name')
                    ->label('Nama Sesi / Acara')
                    ->required()
                    ->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, Get $get, ?string $old, ?string $state): void {
                        $currentKey = (string) ($get('session_key') ?? '');

                        if ($currentKey === '' || $currentKey === Str::slug($old ?? '')) {
                            $set('session_key', Str::slug($state ?? ''));
                        }
                    }),

                TextInput::make('session_key')
                    ->label('Kunci Sesi')
                    ->required()
                    ->maxLength(50)
                    ->alphaDash()
                    ->helperText('Contoh: akad, resepsi (digunakan pada Guest Lock).'),

                DateTimePicker::make('start_datetime')
                    ->label('Waktu Mulai')
                    ->required(),

                DateTimePicker::make('end_datetime')
                    ->label('Waktu Selesai')
                    ->nullable()
                    ->afterOrEqual('start_datetime'),

                Select::make('timezone')
                    ->label('Zona Waktu')
                    ->required()
                    ->default('WITA')
                    ->options([
                        'WIB' => 'WIB (UTC+7)',
                        'WITA' => 'WITA (UTC+8)',
                        'WIT' => 'WIT (UTC+9)',
                    ]),

                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->integer()
                    ->required()
                    ->minValue(0)
                    ->maxValue(127)
                    ->default(function (): int {
                        /** @var Invitation $invitation */
                        $invitation = $this->getOwnerRecord();

                        return ((int) $invitation->events()->max('sort_order')) + 1;
                    }),

                TextInput::make('venue_name')
                    ->label('Nama Lokasi / Gedung')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),

                Textarea::make('address')
                    ->label('Alamat Lengkap')
                    ->required()
                    ->rows(2)
                    ->columnSpanFull(),

                TextInput::make('maps_url')
                    ->label('Tautan Google Maps')
                    ->required()
                    ->url()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('event_name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->badge()
                    ->sortable(),

                TextColumn::make('event_name')
                    ->label('Nama Acara')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record): string => (string) $record->session_key),

                TextColumn::make('start_datetime')
                    ->label('Mulai')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('end_datetime')
                    ->label('Selesai')
                    ->dateTime('H:i')
                    ->placeholder('Selesai'),

                TextColumn::make('timezone')
                    ->label('Zona')
                    ->badge(),

                TextColumn::make('venue_name')
                    ->label('Lokasi')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('maps_url')
                    ->label('Google Maps')
                    ->limit(30)
                    ->icon(Heroicon::OutlinedMapPin)
                    ->url(fn ($record): string => (string) $record->maps_url, shouldOpenInNewTab: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Sesi'),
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
}
