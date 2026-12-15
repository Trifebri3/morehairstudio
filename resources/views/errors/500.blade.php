@php
    $isConnectionIssue = false;
    if (isset($exception)) {
        $msg = strtolower($exception->getMessage());
        $cls = get_class($exception);
        if (
            str_contains($cls, 'QueryException') ||
            str_contains($cls, 'PDOException') ||
            str_contains($cls, 'ConnectionException') ||
            str_contains($msg, 'sqlstate') ||
            str_contains($msg, 'connection') ||
            str_contains($msg, 'timed out') ||
            str_contains($msg, 'refused')
        ) {
            $isConnectionIssue = true;
        }
    }
@endphp
@extends('errors.layout')

@section('title', $isConnectionIssue ? 'Kendala Koneksi Jaringan' : 'Kendala Sementara pada Layanan')
@section('icon_style', 'err-icon-rose')
@section('badge_style', 'err-badge-rose')
@section('category', $isConnectionIssue ? 'Gangguan Koneksi & Jaringan' : 'Kendala Teknis Sementara')

@section('icon')
    <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
    </svg>
@endsection

@section('heading', $isConnectionIssue ? 'Koneksi Layanan Sedang Terganggu' : 'Layanan Sedang Mengalami Kendala')
@section('message', $isConnectionIssue
    ? 'Saat ini sambungan antara aplikasi dan server data sedang mengalami gangguan jaringan sementara. Data Anda tetap aman.'
    : 'Terjadi kendala teknis sementara saat memproses permintaan Anda. Tim teknis kami telah menerima laporannya dan sedang menangani masalah ini.')

@section('hint')
    <strong>Saran:</strong> Pastikan koneksi internet Anda stabil, tunggu beberapa saat, lalu klik <strong>Coba Lagi</strong> atau kembali ke beranda.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">
        Coba Lagi
    </button>
    <a href="/" class="err-btn err-btn-outline">
        Kembali ke Beranda
    </a>
@endsection
