@extends('errors.layout')

@section('title', 'Sedang Pemeliharaan Sistem')
@section('icon_style', 'err-icon-amber')
@section('badge_style', 'err-badge-amber')
@section('category', 'Pemeliharaan Sistem')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
    </svg>
@endsection

@section('heading', 'Sistem Sedang Dalam Pemeliharaan')
@section('message', 'Saat ini layanan MORE Hair Studio sedang menjalani pemeliharaan dan pembaruan berkala agar pengalaman reservasi Anda tetap cepat dan nyaman.')

@section('hint')
    <strong>Apa yang bisa dilakukan?</strong> Tunggu beberapa menit lalu klik tombol <strong>Muat Ulang</strong>. Proses pemeliharaan biasanya berlangsung singkat.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">
        Muat Ulang Halaman
    </button>
@endsection
