@extends('errors.layout')

@section('title', 'Akses Dibatasi')
@section('icon_style', 'err-icon-rose')
@section('badge_style', 'err-badge-rose')
@section('category', 'Pembatasan Akses')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
    </svg>
@endsection

@section('heading', 'Akses ke Halaman Ini Dibatasi')
@section('message', 'Akun yang sedang Anda gunakan belum memiliki izin untuk membuka halaman atau fitur ini.')

@section('hint')
    <strong>Saran:</strong> Jika Anda merasa seharusnya memiliki akses, silakan masuk menggunakan akun yang sesuai atau hubungi administrator studio.
@endsection

@section('actions')
    <a href="/" class="err-btn err-btn-primary">
        Kembali ke Beranda
    </a>
    <button type="button" onclick="window.history.back()" class="err-btn err-btn-outline">
        Halaman Sebelumnya
    </button>
@endsection
