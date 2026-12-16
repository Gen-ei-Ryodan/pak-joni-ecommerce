@extends('layouts.auth')
@section('title', 'Pendaftaran berhasil')
@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <h1 class="auth-title">Pendaftaran berhasil</h1>
            <p class="auth-subtitle">Pilih tujuan Anda. Untuk masuk ke bengkel, gunakan email dan password yang baru dibuat.</p>
            <div class="form">
                <a class="btn btn-primary" href="{{ route('buyer.dashboard') }}">Akses Website Jomoto Center</a>
                <a class="btn btn-primary" href="https://bengkel.jomotocenter.com/login">Akses Layanan Bengkel</a>
            </div>
        </div>
    </div>
@endsection
