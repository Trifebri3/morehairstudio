@extends('errors.layout')

@section('title', 'Perlu Masuk Akun')
@section('icon_style', 'err-icon-blue')
@section('badge_style', 'err-badge-blue')
@section('category', 'Autentikasi Diperlukan')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
    </svg>
@endsection

@section('heading', 'Silakan Masuk Terlebih Dahulu')
@section('message', 'Sesi masuk Anda belum aktif atau telah keluar. Silakan masuk kembali untuk melanjutkan akses ke halaman ini.')

@section('actions')
    <a href="/login" class="err-btn err-btn-primary">
        Masuk ke Akun
    </a>
    <a href="/" class="err-btn err-btn-outline">
        Kembali ke Beranda
    </a>
@endsection
