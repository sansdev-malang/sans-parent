@extends('errors.layout')

@section('code', '419')
@section('tone', 'amber')
@section('title', 'Sesi Halaman Berakhir')
@section('message', 'Token keamanan halaman telah kedaluwarsa karena terlalu lama tidak ada aktivitas. Silakan muat ulang halaman lalu coba kembali.')
@section('show_reload', '1')
@section('icon')
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
</svg>
@endsection
