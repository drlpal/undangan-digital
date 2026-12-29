<?php

namespace App\Filament\Resources\Invitations\RelationManagers;

use App\Models\Invitation;
use App\Services\ImageOptimizerService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class GiftsRelationManager extends RelationManager
{
    protected static string $relationship = 'gifts';

    protected static ?string $title = 'Amplop Digital';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedGift;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('provider_name')
                    ->label('Bank / E-Wallet')
                    ->required()
                    ->maxLength(80)
                    ->placeholder('Contoh: BCA, Mandiri, GoPay, DANA'),

                TextInput::make('account_number')
                    ->label('Nomor Rekening / E-Wallet')
                    ->required()
                    ->maxLength(60),

                TextInput::make('account_holder')
                    ->label('Atas Nama')
                    ->required()
                    ->maxLength(120)
                    ->columnSpanFull(),

                FileUpload::make('qris_image_path')
                    ->label('Gambar QRIS (WebP)')
                    ->disk('public')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->columnSpanFull()
                    ->helperText('Otomatis dikonversi ke WebP (maks 1080px, < 200 KB).')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        /** @var Invitation $invitation */
                        $invitation = $this->getOwnerRecord();
                        $slug = Str::slug((string) $invitation->slug);
                        $directory = 'invitations/'.($slug !== '' ? $slug : 'draft').'/qris';

                        return app(ImageOptimizerService::class)->optimize(
                            $file,
                            $directory,
                            disk: 'public',
                        );
                    }),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('provider_name')
            ->columns([
                TextColumn::make('provider_name')
                    ->label('Bank / E-Wallet')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('account_number')
                    ->label('Nomor Rekening')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Nomor rekening disalin!')
                    ->fontFamily(FontFamily::Mono),

                TextColumn::make('account_holder')
                    ->label('Atas Nama')
                    ->searchable(),

                ImageColumn::make('qris_image_path')
                    ->label('QRIS')
                    ->disk('public')
                    ->visibility('public')
                    ->square()
                    ->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Rekening'),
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
