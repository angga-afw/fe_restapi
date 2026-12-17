<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function showLogin(): View
    {
        return view('pengguna.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        try {
            $response = Http::acceptJson()->timeout(10)
                ->post(rtrim(config('services.pengguna.url'), '/').'/pengguna/login', $credentials);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withInput($request->only('email'))
                ->withErrors(['api' => 'API tidak dapat dihubungi. Silakan coba lagi.']);
        }

        if ($response->status() === 401 || $response->status() === 404) {
            return back()->withInput($request->only('email'))
                ->withErrors(['api' => 'Email atau password tidak sesuai.']);
        }

        $token = $response->json('data.token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            return back()->withInput($request->only('email'))
                ->withErrors(['api' => 'Login gagal. Periksa layanan API dan coba lagi.']);
        }

        $request->session()->regenerate();
        $request->session()->put('pengguna_token', Crypt::encryptString($token));

        return redirect()->route('dashboard')->with('status', 'Login berhasil.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('pengguna_token');
        $request->session()->regenerate();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pengguna_token')) {
            return redirect()->route('login')->withErrors(['api' => 'Silakan login terlebih dahulu.']);
        }

        return view('pengguna.dashboard');
    }

    public function users(Request $request): Response|RedirectResponse
    {
        return $this->showApiList($request, '/pengguna', 'pengguna.users');
    }

    public function products(Request $request): Response|RedirectResponse
    {
        return $this->showApiList($request, '/products', 'pengguna.products');
    }

    private function showApiList(Request $request, string $path, string $view): Response|RedirectResponse
    {
        if (! $request->session()->has('pengguna_token')) {
            return redirect()->route('login')->withErrors(['api' => 'Silakan login terlebih dahulu.']);
        }

        try {
            $response = Http::acceptJson()
                ->withToken(Crypt::decryptString($request->session()->get('pengguna_token')))
                ->timeout(10)
                ->get(rtrim(config('services.pengguna.url'), '/').$path);
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->view($view, ['items' => [], 'apiError' => 'API tidak dapat dihubungi. Silakan coba lagi.'], 502);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            $request->session()->forget('pengguna_token');

            return redirect()->route('login')->withErrors(['api' => 'Sesi API berakhir. Silakan login kembali.']);
        }

        $items = $response->json();
        if (! $response->successful() || ! is_array($items) || ! array_is_list($items)
            || count(array_filter($items, 'is_array')) !== count($items)) {
            return response()->view($view, ['items' => [], 'apiError' => 'Data tidak dapat dimuat. Periksa layanan API dan coba lagi.'], 502);
        }

        return response()->view($view, ['items' => $items, 'apiError' => null]);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pengguna_token')) {
            return redirect()->route('login')->withErrors(['api' => 'Silakan login terlebih dahulu.']);
        }

        return view('pengguna.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (! $request->session()->has('pengguna_token')) {
            return redirect()->route('login')->withErrors(['api' => 'Silakan login terlebih dahulu.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'role' => ['required', 'in:admin,user'],
            'avatar' => ['nullable', 'string', 'max:255'],
        ]);

        if (($data['avatar'] ?? null) === null) {
            unset($data['avatar']);
        }

        try {
            $response = Http::acceptJson()
                ->withToken(Crypt::decryptString($request->session()->get('pengguna_token')))
                ->timeout(10)
                ->post(rtrim(config('services.pengguna.url'), '/').'/pengguna/register', $data);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withInput($request->except('password'))
                ->withErrors(['api' => 'API tidak dapat dihubungi. Silakan coba lagi.']);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            $request->session()->forget('pengguna_token');

            return redirect()->route('login')->withErrors(['api' => 'Sesi API berakhir. Silakan login kembali.']);
        }

        if ($response->status() === 409) {
            return back()->withInput($request->except('password'))
                ->withErrors(['email' => 'Email sudah terdaftar.']);
        }

        if (! $response->successful()) {
            return back()->withInput($request->except('password'))
                ->withErrors(['api' => 'Registrasi gagal. Periksa data dan layanan API, lalu coba lagi.']);
        }

        return redirect()->route('register')->with('status', 'Pengguna berhasil didaftarkan.');
    }
}
