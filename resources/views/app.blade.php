<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-site-name="{{ $site['name'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $site['description'] }}">
    <meta name="theme-color" content="{{ $site['colors']['primary'] }}">
    <title>{{ $site['name'] }}</title>
    @if ($site['favicon_url'])
        <link rel="icon" href="{{ $site['favicon_url'] }}">
    @endif
    <style>
        html:root {
            --color-primary: {{ $site['colors']['primary'] }};
            --color-secondary: {{ $site['colors']['secondary'] }};
            --color-accent: {{ $site['colors']['accent'] }};
            --color-dark: {{ $site['colors']['dark'] }};
            --color-brown: {{ $site['colors']['extra'] }};
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app"></div>
</body>
</html>
