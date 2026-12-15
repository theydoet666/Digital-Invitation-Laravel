@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Minimalist 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Minimalist 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@push('styles')
<style>
    .template-minimalist-01 .minimal-cover {
        background-color: #ffffff;
        color: #222222;
        border-bottom: 1px solid #e5e5e5;
    }
</style>
@endpush

@section('content')
    @include('templates.partials._sections', [
        'themeWrapperClass' => 'template-minimalist-01',
        'themeCoverClass' => 'minimal-cover',
        'themeAccentText' => 'text-secondary',
        'themeButtonClass' => 'btn-dark',
        'themeHeadingClass' => 'text-dark',
        'themeSectionLight' => 'bg-white',
        'themeSectionWarm' => 'bg-light',
    ])
@endsection

@push('scripts')
    @include('templates.partials._scripts')
@endpush
