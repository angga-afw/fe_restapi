<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    public function test_login_obtains_a_token_and_registration_sends_the_expected_data(): void
    {
        Http::fake([
            'localhost:4000/pengguna/login' => Http::response(['data' => ['token' => 'api-token']], 200),
            'localhost:4000/pengguna/register' => Http::response(['status' => 'success'], 201),
        ]);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Data User')->assertSee('Data Product');
        $this->get('/register')->assertOk()->assertSee('Registrasi Pengguna');

        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'user@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'avatar' => 'avatar.png',
        ])->assertRedirect('/register')->assertSessionHas('status');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://localhost:4000/pengguna/login'
            && $request->data() === ['email' => 'admin@example.com', 'password' => 'secret123']);
        Http::assertSent(fn (Request $request) => $request->url() === 'http://localhost:4000/pengguna/register'
            && $request->hasHeader('Authorization', 'Bearer api-token')
            && $request->data() === [
                'name' => 'Pengguna Baru',
                'email' => 'user@example.com',
                'password' => 'secret123',
                'role' => 'admin',
                'avatar' => 'avatar.png',
            ]);
        $this->assertNotSame('api-token', session('pengguna_token'));
    }

    public function test_register_requires_login_and_valid_data(): void
    {
        Http::fake();

        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', [])->assertRedirect('/login');
        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->post('/register', [
                'name' => 'Test',
                'email' => 'invalid',
                'password' => 'short',
                'role' => 'other',
            ])->assertSessionHasErrors(['email', 'password', 'role']);

        Http::assertNothingSent();
    }

    public function test_expired_api_token_requires_a_new_login(): void
    {
        Http::fake(['localhost:4000/pengguna/register' => Http::response([], 403)]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('expired')])
            ->post('/register', [
                'name' => 'Test',
                'email' => 'test@example.com',
                'password' => 'secret123',
                'role' => 'user',
            ])->assertRedirect('/login')->assertSessionHasErrors('api')
            ->assertSessionMissing('pengguna_token');

        Http::assertSent(fn (Request $request) => ! array_key_exists('avatar', $request->data()));
    }

    public function test_duplicate_email_preserves_input_without_the_password(): void
    {
        Http::fake(['localhost:4000/pengguna/register' => Http::response([], 409)]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->from('/register')->post('/register', [
                'name' => 'Test',
                'email' => 'test@example.com',
                'password' => 'secret123',
                'role' => 'user',
            ])->assertRedirect('/register')->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input.name', 'Test')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_login_reports_invalid_credentials(): void
    {
        Http::fake(['localhost:4000/pengguna/login' => Http::response([], 401)]);
        $this->from('/login')->post('/login', ['email' => 'test@example.com', 'password' => 'secret123'])
            ->assertRedirect('/login')->assertSessionHasErrors('api')
            ->assertSessionMissing('pengguna_token')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_login_reports_an_unavailable_api(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection failed'));
        $this->from('/login')->post('/login', ['email' => 'test@example.com', 'password' => 'secret123'])
            ->assertRedirect('/login')->assertSessionHasErrors(['api' => 'API tidak dapat dihubungi. Silakan coba lagi.'])
            ->assertSessionMissing('pengguna_token');
    }

    public function test_logout_removes_the_api_token(): void
    {
        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->post('/logout')->assertRedirect('/login')
            ->assertSessionMissing('pengguna_token');
    }

    public function test_dashboard_and_data_pages_require_login(): void
    {
        Http::preventStrayRequests();

        foreach (['/dashboard', '/users', '/products'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_data_pages_show_api_results_with_bearer_token(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'localhost:4000/pengguna' => Http::response([
                ['id' => 1, 'name' => '<Admin>', 'email' => 'admin@example.com', 'role' => 'admin', 'avatar' => null],
            ]),
            'localhost:4000/products' => Http::response([
                ['kode' => 1, 'nama_product' => 'Kopi', 'kategori' => 'Minuman', 'harga' => 10000, 'stock' => 5, 'status' => 'tersedia'],
            ]),
        ]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->get('/users')->assertOk()->assertSee('&lt;Admin&gt;', false)->assertSee('admin@example.com')->assertDontSee('<Admin>', false);
        $this->get('/products')->assertOk()->assertSee('Kopi')->assertSee('Minuman')->assertSee('10000');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://localhost:4000/pengguna'
            && $request->hasHeader('Authorization', 'Bearer api-token'));
        Http::assertSent(fn (Request $request) => $request->url() === 'http://localhost:4000/products'
            && $request->hasHeader('Authorization', 'Bearer api-token'));
    }

    public function test_empty_data_is_not_reported_as_an_error(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'localhost:4000/pengguna' => Http::response([]),
            'localhost:4000/products' => Http::response([]),
        ]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->get('/users')->assertOk()->assertSee('Belum ada data user.');
        $this->get('/products')->assertOk()->assertSee('Belum ada data product.');
        Http::assertSentCount(2);
    }

    public function test_expired_token_on_data_pages_redirects_to_login(): void
    {
        Http::preventStrayRequests();
        Http::fake(['localhost:4000/products' => Http::response([], 401)]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('expired')])
            ->get('/products')->assertRedirect('/login')
            ->assertSessionHasErrors('api')->assertSessionMissing('pengguna_token');
        Http::assertSentCount(1);
    }

    public function test_data_page_reports_api_failure_and_invalid_response(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'localhost:4000/pengguna' => Http::response(['message' => 'server error'], 500),
            'localhost:4000/products' => Http::response(['message' => 'unexpected response']),
        ]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->get('/users')->assertStatus(502)->assertSee('Data tidak dapat dimuat.');
        $this->get('/products')->assertStatus(502)->assertSee('Data tidak dapat dimuat.');
        Http::assertSentCount(2);
    }

    public function test_data_page_reports_connection_failure(): void
    {
        Http::preventStrayRequests();
        Http::fake(['localhost:4000/products' => Http::failedConnection()]);

        $this->withSession(['pengguna_token' => Crypt::encryptString('api-token')])
            ->get('/products')->assertStatus(502)->assertSee('API tidak dapat dihubungi.');
        Http::assertSentCount(1);
    }
}
