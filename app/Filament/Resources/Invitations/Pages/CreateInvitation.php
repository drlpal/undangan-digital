<?php

namespace App\Filament\Resources\Invitations\Pages;

use App\Filament\Resources\Invitations\InvitationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvitation extends CreateRecord
{
    protected static string $resource = InvitationResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['couple_or_host'] = is_array($data['couple_or_host'] ?? null)
            ? $data['couple_or_host']
            : [];

        $mediaAssets = is_array($data['media_assets'] ?? null)
            ? $data['media_assets']
            : [];

        $data['media_assets'] = [
            'og_image' => $mediaAssets['og_image'] ?? null,
            'audio' => $mediaAssets['audio'] ?? null,
            'gallery' => array_values($mediaAssets['gallery'] ?? []),
            'illustrations' => array_values($mediaAssets['illustrations'] ?? []),
        ];

        return $data;
    }
}
