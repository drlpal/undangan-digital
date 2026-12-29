@props(['invitation'])

@if ($invitation->status === 'preview')
    <div
        role="status"
        data-preview-banner
        class="sticky top-0 z-50 border-b border-amber-300 bg-amber-100 px-4 py-2 text-center text-xs font-medium text-amber-950"
    >
        Mode Pratinjau &mdash; Undangan ini belum dipublikasikan secara final.
    </div>
@endif
