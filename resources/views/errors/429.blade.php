@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan')
@section('icon_style', 'err-icon-amber')
@section('badge_style', 'err-badge-amber')
@section('category', 'Antrean Permintaan')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
    </svg>
@endsection

@section('heading', 'Mohon Tunggu Sejenak')
@section('message', 'Sistem sedang menerima terlalu banyak permintaan dalam waktu singkat. Untuk menjaga kestabilan layanan, akses sementara dibatasi beberapa detik.')

@section('hint')
    <strong>Saran:</strong> Tunggu sekitar 30 detik hingga 1 menit, kemudian klik tombol <strong>Coba Lagi</strong>.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">
        Coba Lagi
    </button>
    <a href="/" class="err-btn err-btn-outline">
        Kembali ke Beranda
    </a>
@endsection
