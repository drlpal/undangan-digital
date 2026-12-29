<?php

namespace App\Filament\Pages;

use App\Services\ThemeRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ThemeOverviewPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Tema Undangan';

    protected static ?string $title = 'Tema Terdaftar';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.theme-overview-page';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearThemeCache')
                ->label('Bersihkan Cache Tema')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->action(function (): void {
                    $registry = app(ThemeRegistry::class);
                    $registry->clearCache();
                    $count = $registry->all()->count();
                    $this->resetTable();

                    Notification::make()
                        ->title('Cache tema dibersihkan')
                        ->body("{$count} tema berhasil dimuat ulang dari disk.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search = null, ?array $filters = null): Collection {
                $themes = app(ThemeRegistry::class)->all()->keyBy('theme_id');

                $activeFilter = $filters['is_active_in_catalog']['value'] ?? null;

                if ($activeFilter === '1' || $activeFilter === '0') {
                    $expected = $activeFilter === '1';
                    $themes = $themes->filter(
                        fn (array $theme): bool => (bool) $theme['is_active_in_catalog'] === $expected
                    );
                }

                if (filled($search)) {
                    $needle = Str::lower(trim($search));

                    $themes = $themes->filter(function (array $theme) use ($needle): bool {
                        return str_contains(Str::lower((string) $theme['display_name']), $needle)
                            || str_contains(Str::lower((string) $theme['theme_id']), $needle)
                            || str_contains(Str::lower((string) $theme['category']), $needle);
                    });
                }

                return $themes;
            })
            ->columns([
                TextColumn::make('display_name')
                    ->label('Nama Tema')
                    ->description(fn (array $record): string => (string) $record['theme_id']),

                TextColumn::make('version')
                    ->label('Versi')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('info'),

                TextColumn::make('eligible_packages')
                    ->label('Paket')
                    ->badge()
                    ->color('warning'),

                IconColumn::make('supports_no_photo')
                    ->label('Mode Tanpa Foto')
                    ->boolean(),

                IconColumn::make('is_active_in_catalog')
                    ->label('Aktif di Katalog')
                    ->boolean(),

                TextColumn::make('demo_slug')
                    ->label('Slug Demo')
                    ->copyable()
                    ->fontFamily(FontFamily::Mono),
            ])
            ->filters([
                SelectFilter::make('is_active_in_catalog')
                    ->label('Status Katalog')
                    ->options([
                        '1' => 'Aktif di Katalog',
                        '0' => 'Nonaktif / Arsip',
                    ]),
            ])
            ->searchable()
            ->paginated(false)
            ->emptyStateHeading('Tidak ada tema ditemukan')
            ->emptyStateDescription('Pastikan setiap folder tema memiliki meta.json yang valid dan tidak diawali garis bawah (_).');
    }
}
