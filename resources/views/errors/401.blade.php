@extends('errors.layout')

@section('code', '401')
@section('tone', 'amber')
@section('title', 'Autentikasi Diperlukan')
@section('message', !empty($exception?->getMessage()) ? $exception->getMessage() : 'Sesi masuk Anda belum aktif atau telah berakhir. Silakan masuk kembali untuk melanjutkan.')
@section('icon')
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
</svg>
@endsection
