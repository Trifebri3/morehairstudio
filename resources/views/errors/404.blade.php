@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan')
@section('icon_style', 'err-icon-blue')
@section('badge_style', 'err-badge-blue')
@section('category', 'Halaman Tidak Tersedia')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
    </svg>
@endsection

@section('heading', 'Halaman Tidak Ditemukan')
@section('message', 'Halaman yang Anda cari mungkin sudah dipindahkan, diperbarui, atau alamat tautan yang dimasukkan kurang tepat.')

@section('hint')
    <strong>Saran:</strong> Periksa kembali alamat tautan Anda atau gunakan tombol di bawah untuk kembali ke beranda MORE Hair Studio.
@endsection

@section('actions')
    <a href="/" class="err-btn err-btn-primary">
        Kembali ke Beranda
    </a>
    <button type="button" onclick="window.history.back()" class="err-btn err-btn-outline">
        Halaman Sebelumnya
    </button>
@endsection
