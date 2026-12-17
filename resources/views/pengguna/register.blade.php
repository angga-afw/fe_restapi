@extends('pengguna.layout')

@section('title', 'Registrasi')

@section('content')
    <h1>Registrasi Pengguna</h1>
    <form class="form-content" method="POST" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Nama</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="6" maxlength="255" autocomplete="new-password" required>
        <label for="role">Role</label>
        <select id="role" name="role" required>
            <option value="user" @selected(old('role', 'user') === 'user')>User</option>
            <option value="admin" @selected(old('role') === 'admin')>Admin</option>
        </select>
        <label for="avatar">Avatar (opsional)</label>
        <input id="avatar" name="avatar" value="{{ old('avatar') }}" maxlength="255" placeholder="URL atau teks avatar">
        <p class="hint">Masukkan alamat atau teks avatar, bukan file.</p>
        <button type="submit">Daftar</button>
    </form>
@endsection
