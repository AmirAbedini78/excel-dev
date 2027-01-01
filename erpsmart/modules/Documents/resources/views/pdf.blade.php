<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app_html_dir($document->locale) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>{{ $document->title }}</title>

    {{-- Define default PDF font family --}}

    <style>
        body {
            font-family: {{ $document->pdfFont()['font-family'] }};
            @if (app_is_rtl($document->locale))
                direction: rtl;
                text-align: right;
            @endif
        }

        @page {
            margin: 0px;
        }

        html,
        body {
            margin: 0px;
        }

        @if ($document->data['pdf']['padding'] ?? null)
            .contentbuilder {
                padding: {{ $document->data['pdf']['padding'] }};
            }
        @endif
    </style>

    {{-- Add signature font --}}

    <style>
        @if ($document->atLeastOneSigned())
            @font-face {
                font-family: 'Dancing Script';
                font-style: normal;
                font-weight: 400;
                src: url("{{ public_path('fonts/DancingScript-Regular.ttf') }}") format("truetype");
            }

            .font-signature {
                font-family: 'Dancing Script' !important;
            }
        @endif
    </style>

    {{-- Self-hosted fonts only (VPN-proof); drop CSS into public/fonts/google/{slug}.css --}}
    @foreach ($document->content->forPdf()->usedGoogleFonts() as $font)
        @php
            $fontName = $font['name'] ?? '';
            $slug = \Illuminate\Support\Str::slug($fontName);
            $localOpenSans = public_path('fonts/open-sans/open-sans.css');
            $localGoogle = public_path("fonts/google/{$slug}.css");
        @endphp
        @if (strcasecmp($fontName, 'Open Sans') === 0 && is_file($localOpenSans))
            <link href="{{ asset('fonts/open-sans/open-sans.css') }}" rel="stylesheet" />
        @elseif (is_file($localGoogle))
            <link href="{{ asset("fonts/google/{$slug}.css") }}" rel="stylesheet" />
        @endif
    @endforeach

    {{-- Add the ionicons font CSS --}}
    @if (is_file($iconsPath = public_path('static/contentbuilder/assets/ionicons/css/ionicons.css')))
        <style>
            {!! str_replace('/fonts', public_path('/fonts'), file_get_contents($iconsPath)) !!}
        </style>
    @endif

    {{-- Content builder CSS for for PDF --}}
    @if (is_file($pdfPath = base_path('resources/css/contentbuilder/pdf.css')))
        <style type="text/css">
            {!! file_get_contents($pdfPath) !!};
        </style>
    @endif

    @includeIf('documents::custom.pdf-head')
</head>

<body>
    @includeIf('documents::custom.pdf-header')
    @includeIf('documents::custom.pdf-footer')

    <main class="contentbuilder">
        {!! $document->content->forPdf() !!}
    </main>
</body>

</html>
