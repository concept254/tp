<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ config('app.name', 'TEE Properties') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#050708">
    <style>
        #boot{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;background:#f4f4f5;transition:opacity .4s}
        #boot.done{opacity:0;pointer-events:none}
        #boot svg path{animation:bootbeat 1.4s ease-in-out infinite}
        #boot svg path:nth-child(2){animation-delay:.25s}#boot svg path:nth-child(3){animation-delay:.5s}
        @keyframes bootbeat{0%,100%{opacity:.18}30%{opacity:1}}
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="bg-mist text-ink antialiased">
    <div id="boot" aria-hidden="true">
        <svg width="96" height="64" viewBox="921 19 583 385"><path d="M931 29H1494L1212.5 153Z" fill="#ED1E24"/><path d="M931 68L1183 191.5V394Z" fill="#3c3c42"/><path d="M1494 68L1242 191.5V394Z" fill="#050708"/></svg>
    </div>
    <noscript><style>#boot{display:none}</style></noscript>
    @inertia
</body>
</html>
