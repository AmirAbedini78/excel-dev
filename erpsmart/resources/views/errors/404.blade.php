@extends('errors::minimal')

@php
    $notFound = app()->getLocale() === 'fa_IR' ? 'صفحه پیدا نشد' : __('Not Found');
@endphp

@section('title', $notFound)
@section('code', '404')
@section('message', $notFound)
