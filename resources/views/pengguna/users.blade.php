@extends('pengguna.layout')

@section('title', 'Data User')

@section('content')
    <h1>Data User</h1>
    <p><a href="{{ route('register') }}">Tambah User</a></p>
    @if ($apiError)
        <p class="errors" role="alert">{{ $apiError }}</p>
    @elseif (count($items) === 0)
        <p>Belum ada data user.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Avatar</th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item['id'] ?? '-' }}</td>
                            <td>{{ $item['name'] ?? '-' }}</td>
                            <td>{{ $item['email'] ?? '-' }}</td>
                            <td>{{ $item['role'] ?? '-' }}</td>
                            <td>{{ $item['avatar'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
