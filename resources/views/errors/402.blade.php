@extends('errors.layout')

@section('title', 'Verifikasi Diperlukan')
@section('icon_style', 'err-icon-slate')
@section('badge_style', 'err-badge-slate')
@section('category', 'Verifikasi Layanan')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
@endsection

@section('heading', 'Layanan Memerlukan Verifikasi')
@section('message', 'Permintaan Anda belum dapat diproses karena memerlukan verifikasi transaksi atau status layanan terlebih dahulu.')

@section('actions')
    <a href="/" class="err-btn err-btn-primary">
        Kembali ke Beranda
    </a>
@endsection
