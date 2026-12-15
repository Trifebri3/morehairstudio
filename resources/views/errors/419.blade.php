@extends('errors.layout')

@section('title', 'Sesi Halaman Berakhir')
@section('icon_style', 'err-icon-amber')
@section('badge_style', 'err-badge-amber')
@section('category', 'Sesi Berakhir')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
@endsection

@section('heading', 'Sesi Halaman Telah Berakhir')
@section('message', 'Demi menjaga keamanan data Anda, sesi formulir ini telah berakhir karena halaman terlalu lama tidak aktif.')

@section('hint')
    <strong>Cara melanjutkan:</strong> Klik tombol <strong>Muat Ulang Halaman</strong> di bawah untuk memperbarui sesi, lalu kirim ulang data Anda.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">
        Muat Ulang Halaman
    </button>
    <a href="/" class="err-btn err-btn-outline">
        Kembali ke Beranda
    </a>
@endsection
