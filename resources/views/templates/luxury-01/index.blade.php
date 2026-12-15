@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Luxury 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Luxury 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@push('styles')
<style>
    .template-luxury-01 .luxury-cover {
        background: radial-gradient(circle at top, #2c241b 0%, #14110f 100%);
        color: #f7f5f0;
    }
</style>
@endpush

@section('content')
    @include('templates.partials._sections', [
        'themeWrapperClass' => 'template-luxury-01',
        'themeCoverClass' => 'luxury-cover',
        'themeAccentText' => 'text-gold',
        'themeButtonClass' => 'btn-gold',
        'themeHeadingClass' => 'text-dark',
        'themeSectionLight' => 'bg-white',
        'themeSectionWarm' => 'bg-warm',
    ])
@endsection

@push('scripts')
    @include('templates.partials._scripts')
@endpush
