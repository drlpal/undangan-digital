<?php

namespace App\Filament\Resources\Invitations\RelationManagers;

use App\Models\Invitation;
use App\Models\Rsvp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RsvpsRelationManager extends RelationManager
{
    protected static string $relationship = 'rsvps';

    protected static ?string $title = 'RSVP & Ucapan';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedChatBubbleLeftRight;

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

                TextColumn::make('attendance_status')
                    ->label('Kehadiran')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hadir' => 'Hadir',
                        'ragu' => 'Ragu',
                        'tidak_hadir' => 'Tidak Hadir',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'hadir' => 'success',
                        'ragu' => 'warning',
                        'tidak_hadir' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('pax_count')
                    ->label('Jumlah Pax')
                    ->sortable()
                    ->suffix(' org'),

                TextColumn::make('session_label')
                    ->label('Sesi')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('message')
                    ->label('Ucapan')
                    ->wrap()
                    ->limit(80)
                    ->placeholder('-'),

                ToggleColumn::make('is_visible')
                    ->label('Tampilkan')
                    ->sortable()
                    ->onColor('success')
                    ->offColor('gray'),

                TextColumn::make('created_at')
                    ->label('Waktu RSVP')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('attendance_status')
                    ->label('Status Kehadiran')
                    ->options([
                        'hadir' => 'Hadir',
                        'tidak_hadir' => 'Tidak Hadir',
                        'ragu' => 'Ragu',
                    ]),

                TernaryFilter::make('is_visible')
                    ->label('Visibilitas Ucapan')
                    ->trueLabel('Ditampilkan')
                    ->falseLabel('Disembunyikan'),
            ])
            ->headerActions([
                Action::make('exportRsvps')
                    ->label('Ekspor RSVP')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->action(fn (): StreamedResponse => $this->streamRsvpExport()),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Write XLSX to a temporary file before streaming so OpenSpout does not corrupt Livewire's output buffer.
     */
    private function streamRsvpExport(): StreamedResponse
    {
        /** @var Invitation $invitation */
        $invitation = $this->getOwnerRecord();
        $query = $this->getFilteredSortedTableQuery();
        $rsvps = $query ? $query->get() : $invitation->rsvps()->latest()->get();

        $rows = $rsvps->map(fn (Rsvp $rsvp): array => [
            'Nama Tamu' => $rsvp->guest_name,
            'Status Kehadiran' => match ($rsvp->attendance_status) {
                'hadir' => 'Hadir',
                'ragu' => 'Ragu',
                'tidak_hadir' => 'Tidak Hadir',
                default => $rsvp->attendance_status,
            },
            'Jumlah Tamu (Pax)' => $rsvp->pax_count,
            'Sesi' => $rsvp->session_label ?? '',
            'Ucapan' => $rsvp->message ?? '',
            'Tampilkan' => $rsvp->is_visible ? 'Ya' : 'Tidak',
            'Waktu RSVP' => $rsvp->created_at?->format('Y-m-d H:i:s') ?? '',
        ]);

        $slug = Str::slug((string) $invitation->slug) ?: 'undangan';
        $fileName = "rsvp-{$slug}-".now()->format('Ymd-His').'.xlsx';
        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rsvp-export-'.Str::ulid().'.xlsx';

        (new FastExcel($rows))
            ->escapeFormulas()
            ->export($tempPath);

        return response()->streamDownload(function () use ($tempPath): void {
            try {
                readfile($tempPath);
            } finally {
                @unlink($tempPath);
            }
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
