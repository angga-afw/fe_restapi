@extends('pengguna.layout')

@section('title', 'Login')

@section('content')
    <h1>Login API</h1>
    <p class="hint">Masuk dengan akun yang sudah terdaftar untuk mendaftarkan pengguna baru.</p>
    <form class="form-content" method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="username" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="6" autocomplete="current-password" required>
        <button type="submit">Login</button>
    </form>
@endsection
