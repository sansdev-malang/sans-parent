@extends('errors.layout')

@section('code', '402')
@section('tone', 'amber')
@section('title', 'Akses Memerlukan Otorisasi')
@section('message', !empty($exception?->getMessage()) ? $exception->getMessage() : 'Permintaan ini memerlukan verifikasi atau aktivasi layanan terlebih dahulu.')
@section('icon')
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
</svg>
@endsection
