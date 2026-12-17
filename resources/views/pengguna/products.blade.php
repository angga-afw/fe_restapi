@extends('pengguna.layout')

@section('title', 'Data Product')

@section('content')
    <h1>Data Product</h1>
    @if ($apiError)
        <p class="errors" role="alert">{{ $apiError }}</p>
    @elseif (count($items) === 0)
        <p>Belum ada data product.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Nama Product</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item['kode'] ?? '-' }}</td>
                            <td>{{ $item['nama_product'] ?? '-' }}</td>
                            <td>{{ $item['kategori'] ?? '-' }}</td>
                            <td>{{ $item['harga'] ?? '-' }}</td>
                            <td>{{ $item['stock'] ?? '-' }}</td>
                            <td>{{ $item['status'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
