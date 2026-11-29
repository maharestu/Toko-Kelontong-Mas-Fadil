<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_account_manager(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);

        $this->actingAs($kasir)->get('/accounts')->assertForbidden();
        $this->actingAs($kurir)->get('/accounts')->assertForbidden();
    }

    public function test_admin_can_view_account_manager(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->create(['role' => UserRole::Kasir, 'name' => 'Kasir Uji']);

        $response = $this->actingAs($admin)->get('/accounts');

        $response->assertOk();
        $response->assertSee('Akun Manager');
        $response->assertSee($kasir->name);
    }

    public function test_admin_can_create_new_account_with_verified_email(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/accounts', [
            'name' => 'Pegawai Baru',
            'email' => 'pegawai@tokomasadil.com',
            'role' => UserRole::Kasir->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'pegawai@tokomasadil.com')->first();
        $this->assertNotNull($created);
        $this->assertSame(UserRole::Kasir, $created->role);
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue(Hash::check('password123', $created->password));
    }

    public function test_admin_can_reset_password_without_old_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->create([
            'role' => UserRole::Kasir,
            'password' => Hash::make('sandi-lama'),
        ]);

        $response = $this->actingAs($admin)->put(route('accounts.reset-password', $kasir), [
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ]);

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('sandi-baru-123', $kasir->fresh()->password));
    }

    public function test_admin_can_delete_unused_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);

        $response = $this->actingAs($admin)->delete(route('accounts.destroy', $kurir));

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $kurir->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)
            ->from(route('accounts.index'))
            ->delete(route('accounts.destroy', $admin));

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_account_with_transaction_history(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        Sale::create([
            'user_id' => $kasir->id,
            'order_type' => OrderType::Direct,
            'total_amount' => 25000,
            'payment_type' => PaymentType::Langsung,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('accounts.index'))
            ->delete(route('accounts.destroy', $kasir));

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $kasir->id]);
    }
}
