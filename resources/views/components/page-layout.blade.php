@props(['title' => null, 'links' => [], 'previewTitle' => null])
@php
    $title = $title ?? (app(\App\Services\Seo\ContentCatalog::class)->current()['title'] ?? '');
    $links = $links ?: ($title ? [['label' => $title]] : []);
@endphp
<x-front-layout :preview-title="$previewTitle">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>
    <!-- <section class="breadcrumb-header">
        <div class="breadcrumb-overlay"></div>

        <div class="breadcrumb-content container">
            <h1 class="page-title">{{ $title ?? 'Page Title' }}</h1>

            <div class="breadcrumb">
                <a href="/">Home</a>
                <span>/</span>
                <span class="current">{{ $title ?? 'Page Title' }}</span>
            </div>
        </div>
    </section> -->

    <x-breadcrumb :title="$title" :links="$links"></x-breadcrumb>

    {{ $slot }}

    <section class="consult-hero">
        <img src="{{ asset('img/ctabg.png') }}" alt="Business Consultation" class="consult-hero__bg" />
        <div class="consult-hero__overlay"></div>

        <div class="consult-hero__wrapper">
            <div class="consult-hero__content">
            <span class="consult-hero__badge">Get Consultations</span>
            
            <h1 class="consult-hero__title">
                Get your business <br />
                consultation today
            </h1>

            <p class="consult-hero__text">
                SMEs friendly architecture, 10+ solutions to explore
            </p>

            <div class="consult-hero__actions">
                <a href="/contact-us/#contact" class="consult-hero__btn">Start Free Trial</a>
            </div>
            </div>

            <div class="consult-hero__media">
            <a href="#" class="consult-hero__play">
                ▶
            </a>
            </div>
        </div>
    </section>


</x-front-layout>