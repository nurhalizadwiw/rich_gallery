<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_admin_requests_redirect_to_login(): void
    {
        $this->get('/admin/pembayaran')
            ->assertRedirect('/admin/login');
    }

    public function test_valid_admin_credentials_start_a_session_and_open_the_dashboard(): void
    {
        Admin::create([
            'nama_admin' => 'Nurhaliza',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $this->post('/admin/login', [
            'username' => 'admin@example.test',
            'password' => 'secret-password',
        ])
            ->assertRedirect('/admin/dashboard')
            ->assertSessionHas('_token');

        $this->get('/admin/pembayaran')->assertOk();
    }

    public function test_invalid_admin_credentials_do_not_start_a_session(): void
    {
        Admin::create([
            'nama_admin' => 'Nurhaliza',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'username' => 'admin@example.test',
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username');

        $this->get('/admin/pembayaran')->assertRedirect('/admin/login');
    }

    public function test_admin_can_end_the_session(): void
    {
        $admin = Admin::create([
            'nama_admin' => 'Nurhaliza',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
        ]);
        $this->actingAs($admin, 'admin');

        $this->post('/admin/logout')
            ->assertRedirect('/admin/login');

        $this->get('/admin/pembayaran')->assertRedirect('/admin/login');
    }
}
