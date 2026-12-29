@props([
    'invitation',
    'description' => null,
])

@php
    $couple = is_array($invitation->couple_or_host) ? $invitation->couple_or_host : [];
    $media = is_array($invitation->media_assets) ? $invitation->media_assets : [];

    $resolvedDescription = \Illuminate\Support\Str::limit(
        is_string($description) && filled($description)
            ? $description
            : (is_string($couple['opening_text'] ?? null) && filled($couple['opening_text'])
                ? $couple['opening_text']
                : $invitation->title),
        160,
    );

    $ogImagePath = $media['og_image'] ?? null;
    $ogImageUrl = null;

    if (is_string($ogImagePath) && filled($ogImagePath)) {
        $rawUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($ogImagePath);

        if (! str_starts_with($rawUrl, 'http://') && ! str_starts_with($rawUrl, 'https://')) {
            $rawUrl = url($rawUrl);
        }

        $ogImageUrl = preg_replace('#^http://#i', 'https://', $rawUrl) ?: $rawUrl;
    }
@endphp

<title>{{ $invitation->title }}</title>
<meta name="description" content="{{ $resolvedDescription }}">

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $invitation->title }}">
<meta property="og:description" content="{{ $resolvedDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta name="twitter:card" content="summary_large_image">

@if ($ogImageUrl)
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif
