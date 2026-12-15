@extends('layouts.public')

@section('title', 'MORE Hair Studio | Barbershop Terbaik di Bandung — Haircut, Perm & Grooming Cihapit')
@section('meta_description', 'MORE Hair Studio adalah barbershop & hair studio premium di Cihapit, Kota Bandung. Precision Haircut, Korean Design Perm, Down Perm, Keratin Treatment, konsultasi 10 menit Define Session, dan booking online tanpa antre.')

@section('content')
<div class="bg-white">
    <!-- 1. Hero & Brand Inlook with Authentic Studio Interior -->
    <x-public.hero />

    <!-- 2. Brand Profile: Human-Hair Centered Design & Candid Photography -->
    <x-public.brand-profile />

    <!-- 3. Transparent Detailed Price List -->
    <x-public.official-price-list :services="$services" />

    <!-- 4. Hair Artists Collective -->
    <x-public.stylist-section :stylists="$stylists" />

    <!-- 5. Dynamic Studio Locations (Schedules & details per outlet from database) -->
    <x-public.outlet-section :outlets="$outlets" />

    @php
        $galleryImages = [];
        for ($i = 4; $i <= 17; $i++) {
            $galleryImages[] = "/images/gallery-{$i}.jpg";
        }
    @endphp
    <!-- Gallery -->
    <x-public.gallery-section :images="$galleryImages" />

    <!-- 6. 3 Easy Steps to Book Online -->
    <x-public.easy-steps />

    <!-- 6B. Verified Guest Reviews & Auto-Synced Testimonials -->
    <x-public.review-section :reviews="$reviews" />

    <!-- 7. AEO & GEO Authoritative FAQ (Barbershop Bandung) -->
    <x-public.faq-aeo />

    <!-- 8. General Studio Contact & Inquiries -->
    <x-public.studio-info />
</div>
@endsection
