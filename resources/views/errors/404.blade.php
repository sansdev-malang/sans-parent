@extends('errors.layout')

@section('code', '404')
@section('tone', 'slate')
@section('title', 'Halaman Tidak Ditemukan')
@section('message', !empty($exception?->getMessage()) ? $exception->getMessage() : 'Halaman atau data yang Anda cari tidak tersedia, sudah dihapus, atau alamat URL tidak tepat.')
@section('icon')
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="m13.5 8.5-5 5"/><path d="m8.5 8.5 5 5"/>
</svg>
@endsection
