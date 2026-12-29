<?php

namespace App\Filament\Resources\Invitations\Tables;

use App\Models\Invitation;
use App\Services\ThemeRegistry;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->copyable()
                    ->icon(Heroicon::OutlinedLink)
                    ->toggleable(),

                TextColumn::make('package_tier')
                    ->label('Paket')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'essential' => 'gray',
                        'signature' => 'warning',
                        'exclusive' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('theme_id')
                    ->label('Tema')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => app(ThemeRegistry::class)->find($state)['display_name'] ?? $state),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'preview' => 'info',
                        'published' => 'success',
                        'archived' => 'gray',
                        default => 'gray',
                    }),

                IconColumn::make('photo_mode')
                    ->label('Mode Foto')
                    ->boolean()
                    ->toggleable(),

                IconColumn::make('guest_lock_enabled')
                    ->label('Guest Lock')
                    ->boolean()
                    ->toggleable(),

                TextColumn::make('custom_domain')
                    ->label('Domain')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('expires_at')
                    ->label('Masa Aktif')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->placeholder('Tanpa batas')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'preview' => 'Preview',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),

                SelectFilter::make('package_tier')
                    ->label('Paket')
                    ->options([
                        'essential' => 'Essential',
                        'signature' => 'Signature',
                        'exclusive' => 'Exclusive',
                    ]),

                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),

                ReplicateAction::make()
                    ->label('Duplikat')
                    ->visible(fn (Invitation $record): bool => ! $record->trashed())
                    ->excludeAttributes(['slug', 'custom_domain', 'client_dashboard_token'])
                    ->beforeReplicaSaved(function (Invitation $record, Invitation $replica): void {
                        $replicaSlug = self::generateUniqueCopySlug($record->slug);

                        $replica->slug = $replicaSlug;
                        $replica->title = Str::limit($record->title, 168, '').' (Salinan)';
                        $replica->custom_domain = null;
                        $replica->client_dashboard_token = Str::random(64);
                        $replica->status = 'preview';
                        $replica->media_assets = self::copyMediaAssets(
                            is_array($replica->media_assets) ? $replica->media_assets : [],
                            $record->slug,
                            $replicaSlug,
                        );
                    })
                    ->after(function (Invitation $record, Invitation $replica): void {
                        foreach ($record->events()->get() as $event) {
                            $eventReplica = $event->replicate(['invitation_id']);
                            $eventReplica->invitation_id = $replica->getKey();
                            $eventReplica->save();
                        }

                        foreach ($record->gifts()->get() as $gift) {
                            $giftReplica = $gift->replicate(['invitation_id']);
                            $giftReplica->invitation_id = $replica->getKey();

                            if (is_string($giftReplica->qris_image_path) && filled($giftReplica->qris_image_path)) {
                                $giftReplica->qris_image_path = self::copySingleAsset(
                                    $giftReplica->qris_image_path,
                                    $record->slug,
                                    $replica->slug,
                                );
                            }

                            $giftReplica->save();
                        }
                    }),

                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    private static function generateUniqueCopySlug(string $sourceSlug): string
    {
        $base = Str::limit($sourceSlug, 108, '').'-copy';
        $candidate = $base;
        $counter = 2;

        while (Invitation::withTrashed()->where('slug', $candidate)->exists()) {
            $suffix = "-{$counter}";
            $candidate = Str::limit($base, 120 - strlen($suffix), '').$suffix;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Copy stored media assets into the replica's own directory so force-deleting one never breaks the other.
     *
     * @param  array<string, mixed>  $mediaAssets
     * @return array<string, mixed>
     */
    private static function copyMediaAssets(array $mediaAssets, string $sourceSlug, string $targetSlug): array
    {
        foreach (['og_image', 'audio'] as $singleKey) {
            if (is_string($mediaAssets[$singleKey] ?? null) && filled($mediaAssets[$singleKey])) {
                $mediaAssets[$singleKey] = self::copySingleAsset($mediaAssets[$singleKey], $sourceSlug, $targetSlug);
            }
        }

        foreach (['gallery', 'illustrations'] as $listKey) {
            if (! is_array($mediaAssets[$listKey] ?? null)) {
                continue;
            }

            $copiedPaths = [];

            foreach ($mediaAssets[$listKey] as $path) {
                if (is_string($path) && filled($path)) {
                    $copiedPaths[] = self::copySingleAsset($path, $sourceSlug, $targetSlug);
                }
            }

            $mediaAssets[$listKey] = $copiedPaths;
        }

        return $mediaAssets;
    }

    private static function copySingleAsset(string $sourcePath, string $sourceSlug, string $targetSlug): string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($sourcePath)) {
            return $sourcePath;
        }

        $sourcePrefix = "invitations/{$sourceSlug}/";
        $relativePath = str_starts_with($sourcePath, $sourcePrefix)
            ? substr($sourcePath, strlen($sourcePrefix))
            : basename($sourcePath);

        $targetPath = "invitations/{$targetSlug}/{$relativePath}";
        $disk->copy($sourcePath, $targetPath);

        return $targetPath;
    }
}
