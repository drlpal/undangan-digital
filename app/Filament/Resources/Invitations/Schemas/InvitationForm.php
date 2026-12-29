<?php

namespace App\Filament\Resources\Invitations\Schemas;

use App\Models\Invitation;
use App\Services\ImageOptimizerService;
use App\Services\ThemeRegistry;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class InvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('InvitationTabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        self::infoAndStatusTab(),
                        self::coupleOrHostTab(),
                        self::mediaAssetsTab(),
                        self::themeAndDomainTab(),
                    ]),
            ]);
    }

    private static function infoAndStatusTab(): Tab
    {
        return Tab::make('Info & Status')
            ->icon(Heroicon::OutlinedInformationCircle)
            ->columns(2)
            ->schema([
                TextInput::make('title')
                    ->label('Judul Undangan')
                    ->required()
                    ->maxLength(180)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, Set $set, Get $get, ?string $old, ?string $state): void {
                        if ($operation !== 'create') {
                            return;
                        }

                        $currentSlug = (string) ($get('slug') ?? '');

                        if ($currentSlug === '' || $currentSlug === Str::slug($old ?? '')) {
                            $set('slug', Str::slug($state ?? ''));
                        }
                    }),

                TextInput::make('slug')
                    ->label('Slug URL')
                    ->required()
                    ->maxLength(120)
                    ->alphaDash()
                    ->unique(Invitation::class, 'slug', ignoreRecord: true),

                Select::make('package_tier')
                    ->label('Paket')
                    ->required()
                    ->default('essential')
                    ->live()
                    ->options([
                        'essential' => 'Essential',
                        'signature' => 'Signature',
                        'exclusive' => 'Exclusive',
                    ]),

                Select::make('theme_id')
                    ->label('Tema Undangan')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->options(function (Get $get): array {
                        $registry = app(ThemeRegistry::class);
                        $tier = $get('package_tier');
                        $filtered = $registry->asSelectOptions(is_string($tier) ? $tier : null);

                        return $filtered !== [] ? $filtered : $registry->asSelectOptions();
                    }),

                Select::make('status')
                    ->label('Status')
                    ->required()
                    ->default('preview')
                    ->options([
                        'preview' => 'Preview',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),

                DateTimePicker::make('expires_at')
                    ->label('Masa Aktif Hingga')
                    ->nullable(),

                Toggle::make('photo_mode')
                    ->label('Mode Foto (Galeri Aktif)')
                    ->default(true),

                Toggle::make('guest_lock_enabled')
                    ->label('Aktifkan Guest Lock')
                    ->default(false),
            ]);
    }

    private static function coupleOrHostTab(): Tab
    {
        return Tab::make('Mempelai / Penyelenggara')
            ->icon(Heroicon::OutlinedHeart)
            ->schema([
                Section::make('Mempelai Pria / Penyelenggara 1')
                    ->columns(2)
                    ->schema([
                        TextInput::make('couple_or_host.groom_nickname')
                            ->label('Nama Panggilan')
                            ->required()
                            ->maxLength(80),

                        TextInput::make('couple_or_host.groom_fullname')
                            ->label('Nama Lengkap & Gelar')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('couple_or_host.groom_parents')
                            ->label('Nama Orang Tua')
                            ->maxLength(200)
                            ->columnSpanFull(),
                    ]),

                Section::make('Mempelai Wanita / Penyelenggara 2')
                    ->columns(2)
                    ->schema([
                        TextInput::make('couple_or_host.bride_nickname')
                            ->label('Nama Panggilan')
                            ->maxLength(80),

                        TextInput::make('couple_or_host.bride_fullname')
                            ->label('Nama Lengkap & Gelar')
                            ->maxLength(150),

                        TextInput::make('couple_or_host.bride_parents')
                            ->label('Nama Orang Tua')
                            ->maxLength(200)
                            ->columnSpanFull(),
                    ]),

                Textarea::make('couple_or_host.opening_text')
                    ->label('Teks Pembuka')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),

                Repeater::make('couple_or_host.love_story')
                    ->label('Love Story Timeline')
                    ->defaultItems(0)
                    ->reorderable()
                    ->collapsible()
                    ->cloneable()
                    ->addActionLabel('Tambah Momen')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('year')
                            ->label('Tahun / Waktu')
                            ->required()
                            ->maxLength(30),

                        TextInput::make('title')
                            ->label('Judul Momen')
                            ->required()
                            ->maxLength(120),

                        Textarea::make('story')
                            ->label('Cerita Singkat')
                            ->required()
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function mediaAssetsTab(): Tab
    {
        return Tab::make('Media & Aset')
            ->icon(Heroicon::OutlinedPhoto)
            ->columns(2)
            ->schema([
                FileUpload::make('media_assets.og_image')
                    ->label('Foto Sampul (OG Image / Thumbnail WhatsApp)')
                    ->disk('public')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->columnSpanFull()
                    ->helperText('Otomatis dioptimasi menjadi gambar 1200×630px (< 200 KB) kompatibel untuk thumbnail WhatsApp.')
                    ->saveUploadedFileUsing(
                        fn (TemporaryUploadedFile $file, Get $get, ?Invitation $record): string => app(ImageOptimizerService::class)
                            ->optimizeOgImage(
                                $file,
                                self::resolveAssetDirectory($get, $record),
                                format: 'jpg',
                                disk: 'public',
                            )
                    ),

                FileUpload::make('media_assets.gallery')
                    ->label('Galeri Foto')
                    ->disk('public')
                    ->visibility('public')
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(15)
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->columnSpanFull()
                    ->helperText('Maksimal 15 foto. Otomatis dikonversi ke WebP (maks 1080px, < 200 KB).')
                    ->saveUploadedFileUsing(
                        fn (TemporaryUploadedFile $file, Get $get, ?Invitation $record): string => app(ImageOptimizerService::class)
                            ->optimize(
                                $file,
                                self::resolveAssetDirectory($get, $record).'/gallery',
                                disk: 'public',
                            )
                    ),

                FileUpload::make('media_assets.illustrations')
                    ->label('Ilustrasi Flat Vector (SVG / WebP)')
                    ->disk('public')
                    ->visibility('public')
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(10)
                    ->acceptedFileTypes(['image/svg+xml', 'image/webp', 'image/png', 'image/jpeg'])
                    ->maxSize(2048)
                    ->helperText('File SVG disimpan apa adanya; PNG/JPG/WebP otomatis dioptimasi ke WebP.')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, Get $get, ?Invitation $record): string {
                        $directory = self::resolveAssetDirectory($get, $record).'/illustrations';

                        if (in_array($file->getMimeType(), ['image/svg+xml', 'image/svg'], true)) {
                            return (string) $file->storeAs(
                                $directory,
                                Str::ulid().'.svg',
                                [
                                    'disk' => 'public',
                                    'visibility' => 'public',
                                ],
                            );
                        }

                        return app(ImageOptimizerService::class)->optimize(
                            $file,
                            $directory,
                            disk: 'public',
                        );
                    }),

                FileUpload::make('media_assets.audio')
                    ->label('Audio Latar (MP3)')
                    ->disk('public')
                    ->visibility('public')
                    ->directory(fn (Get $get, ?Invitation $record): string => self::resolveAssetDirectory($get, $record).'/audio')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3'])
                    ->maxSize(1536)
                    ->helperText('Format MP3 terkompresi, maksimal 1,5 MB.'),
            ]);
    }

    private static function themeAndDomainTab(): Tab
    {
        return Tab::make('Kustomisasi Tema & Domain')
            ->icon(Heroicon::OutlinedSwatch)
            ->columns(2)
            ->schema([
                Section::make('Opsi & Variasi Tema')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ColorPicker::make('accent_color_picker')
                            ->label('Warna Aksen')
                            ->hex()
                            ->dehydrated(false)
                            ->live()
                            ->afterStateHydrated(function (Set $set, Get $get): void {
                                $options = $get('theme_options');
                                $accent = is_array($options) ? ($options['accent_color'] ?? null) : null;
                                $set('accent_color_picker', is_string($accent) ? $accent : null);
                            })
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                $options = $get('theme_options');
                                $options = is_array($options) ? $options : [];

                                if (filled($state)) {
                                    $options['accent_color'] = $state;
                                } else {
                                    unset($options['accent_color']);
                                }

                                $set('theme_options', $options);
                            }),

                        KeyValue::make('theme_options')
                            ->label('Opsi & Variasi Tema')
                            ->keyLabel('Kunci Opsi')
                            ->valueLabel('Nilai')
                            ->keyPlaceholder('accent_color / motif / frame_style')
                            ->valuePlaceholder('#C9A227 / ukiran-kutai / classic-arch')
                            ->addActionLabel('Tambah Opsi Tema')
                            ->default(['accent_color' => '#C9A227'])
                            ->reorderable()
                            ->columnSpanFull(),
                    ]),

                Section::make('Domain & Integrasi')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('custom_domain')
                            ->label('Custom Domain')
                            ->nullable()
                            ->maxLength(150)
                            ->unique(Invitation::class, 'custom_domain', ignoreRecord: true)
                            ->placeholder('contoh: rizky-nadya.com')
                            ->dehydrateStateUsing(function (?string $state): ?string {
                                if (blank($state)) {
                                    return null;
                                }

                                $normalized = preg_replace('#^https?://#i', '', trim($state)) ?? '';
                                $normalized = strtolower(rtrim($normalized, '/'));

                                return $normalized !== '' ? $normalized : null;
                            }),

                        TextInput::make('google_sheet_webhook_url')
                            ->label('Google Sheet Webhook URL')
                            ->nullable()
                            ->url()
                            ->maxLength(2000),
                    ]),

                Section::make('Tautan Cepat Klien')
                    ->columns(1)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('client_links_notice')
                            ->hiddenLabel()
                            ->state('Simpan undangan terlebih dahulu untuk menghasilkan tautan Preview, Link Generator, dan Portal RSVP Klien.')
                            ->visible(fn (?Invitation $record): bool => $record === null),

                        self::clientQuickLinkEntry(
                            name: 'preview_url',
                            label: 'Tautan Preview Undangan',
                            icon: Heroicon::OutlinedEye,
                            copiedMessage: 'Tautan preview disalin!',
                            urlResolver: static fn (Invitation $record): string => $record->previewUrl(),
                        ),

                        self::clientQuickLinkEntry(
                            name: 'link_generator_url',
                            label: 'Tautan Link Generator Tamu',
                            icon: Heroicon::OutlinedLink,
                            copiedMessage: 'Tautan link generator disalin!',
                            urlResolver: static fn (Invitation $record): string => $record->linkGeneratorUrl(),
                        ),

                        self::clientQuickLinkEntry(
                            name: 'rsvp_portal_url',
                            label: 'Tautan Portal RSVP Klien',
                            icon: Heroicon::OutlinedClipboardDocumentList,
                            copiedMessage: 'Tautan portal RSVP disalin!',
                            urlResolver: static fn (Invitation $record): string => $record->rsvpPortalUrl(),
                        ),
                    ]),
            ]);
    }

    private static function clientQuickLinkEntry(
        string $name,
        string $label,
        Heroicon $icon,
        string $copiedMessage,
        Closure $urlResolver,
    ): TextEntry {
        return TextEntry::make($name)
            ->label($label)
            ->icon($icon)
            ->color('primary')
            ->fontFamily(FontFamily::Mono)
            ->extraAttributes(['class' => 'break-all'])
            ->state(static fn (?Invitation $record): ?string => $record !== null ? $urlResolver($record) : null)
            ->url(static fn (?Invitation $record): ?string => $record !== null ? $urlResolver($record) : null, shouldOpenInNewTab: true)
            ->visible(static fn (?Invitation $record): bool => $record !== null)
            ->afterContent([
                Action::make("open_{$name}")
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->button()
                    ->size(Size::Small)
                    ->color('gray')
                    ->url(static fn (?Invitation $record): ?string => $record !== null ? $urlResolver($record) : null, shouldOpenInNewTab: true),

                Action::make("copy_{$name}")
                    ->label('Salin')
                    ->icon(Heroicon::OutlinedClipboardDocument)
                    ->button()
                    ->size(Size::Small)
                    ->color('gray')
                    ->alpineClickHandler(static function (?Invitation $record) use ($urlResolver, $copiedMessage): string {
                        if ($record === null) {
                            return '';
                        }

                        $urlJs = Js::from($urlResolver($record));
                        $messageJs = Js::from($copiedMessage);

                        return <<<JS
                            (() => {
                                const text = {$urlJs};
                                const message = {$messageJs};
                                const notify = () => \$tooltip(message, { theme: \$store.theme, timeout: 2000 });
                                const fallbackCopy = () => {
                                    const textarea = document.createElement('textarea');
                                    textarea.value = text;
                                    textarea.setAttribute('readonly', '');
                                    textarea.style.position = 'fixed';
                                    textarea.style.opacity = '0';
                                    document.body.appendChild(textarea);
                                    textarea.select();
                                    try {
                                        document.execCommand('copy');
                                        notify();
                                    } finally {
                                        document.body.removeChild(textarea);
                                    }
                                };

                                if (window.navigator.clipboard && window.isSecureContext) {
                                    window.navigator.clipboard.writeText(text)
                                        .then(notify)
                                        .catch(fallbackCopy);
                                    return;
                                }

                                fallbackCopy();
                            })()
                            JS;
                    }),
            ]);
    }

    private static function resolveAssetDirectory(Get $get, ?Invitation $record): string
    {
        $slug = Str::slug((string) ($get('slug') ?: $record?->slug ?: 'draft'));

        return 'invitations/'.($slug !== '' ? $slug : 'draft');
    }
}
