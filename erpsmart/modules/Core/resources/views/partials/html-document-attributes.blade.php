@php
    $htmlDir = app_html_dir();
    $htmlLang = str_replace('_', '-', app()->getLocale());
@endphp
lang="{{ $htmlLang }}" dir="{{ $htmlDir }}"@if(app_is_rtl()) class="rtl"@endif