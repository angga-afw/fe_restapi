<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Pengguna</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #1e293b; font-family: system-ui, sans-serif; }
        main { width: min(100% - 2rem, 60rem); margin: 3rem auto; padding: 2rem; background: white; border-radius: .75rem; box-shadow: 0 8px 24px #0f172a18; }
        h1 { margin-top: 0; font-size: 1.5rem; }
        label { display: block; margin: 1rem 0 .4rem; font-weight: 600; }
        input, select { width: 100%; padding: .7rem; border: 1px solid #94a3b8; border-radius: .4rem; font: inherit; }
        button { margin-top: 1.25rem; padding: .7rem 1rem; border: 0; border-radius: .4rem; background: #1d4ed8; color: white; font: inherit; cursor: pointer; }
        .message { padding: .75rem; border-radius: .4rem; background: #dcfce7; }
        .errors { padding: .75rem 1.75rem; border-radius: .4rem; background: #fee2e2; color: #991b1b; }
        .hint { color: #475569; font-size: .875rem; }
        .logout { background: #475569; }
        nav { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; margin-bottom: 2rem; }
        nav a { color: #1d4ed8; }
        nav form, nav button { margin: 0; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: .7rem; border-bottom: 1px solid #cbd5e1; }
        .form-content { max-width: 28rem; }
    </style>
</head>
<body>
    <main>
        @if (session()->has('pengguna_token'))
            <nav aria-label="Menu utama">
                <a href="{{ route('dashboard') }}">Halaman Utama</a>
                <a href="{{ route('users.index') }}">Data User</a>
                <a href="{{ route('products.index') }}">Data Product</a>
                <a href="{{ route('register') }}">Tambah User</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout" type="submit">Logout</button>
                </form>
            </nav>
        @endif
        @if (session('status'))
            <p class="message" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="errors" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
