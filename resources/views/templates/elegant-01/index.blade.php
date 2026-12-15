@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Elegant 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Elegant 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@section('content')
    @include('templates.partials._sections', [
        'themeWrapperClass' => 'template-elegant-01',
        'themeCoverClass' => 'bg-forest text-light',
        'themeAccentText' => 'text-gold',
        'themeButtonClass' => 'btn-gold',
        'themeHeadingClass' => 'text-primary',
        'themeSectionLight' => 'bg-white',
        'themeSectionWarm' => 'bg-warm',
    ])
@endsection

@push('scripts')
    @include('templates.partials._scripts')
@endpush
