<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_customer_routes_redirect_unauthenticated_users_to_login(): void
    {
        $customer = Customer::create(['name' => 'Bu Siti']);

        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->post(route('customers.store'), ['name' => 'Baru'])->assertRedirect(route('login'));
        $this->put(route('customers.update', $customer), ['name' => 'Ubah'])->assertRedirect(route('login'));
        $this->delete(route('customers.destroy', $customer))->assertRedirect(route('login'));
    }

    public function test_customer_index_displays_spending_and_kasbon_badges(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $cleanCustomer = Customer::create(['name' => 'Bu Siti', 'phone' => '081233445566']);
        $overdueCustomer = Customer::create(['name' => 'Warung Bu RT', 'phone' => '081399887766']);

        Sale::create([
            'user_id' => $kasir->id,
            'customer_id' => $cleanCustomer->id,
            'customer_name' => $cleanCustomer->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 250000,
            'payment_type' => PaymentType::Langsung,
        ]);

        Sale::create([
            'user_id' => $kasir->id,
            'customer_id' => $overdueCustomer->id,
            'customer_name' => $overdueCustomer->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 640000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => now()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($kasir)->get(route('customers.index'));

        $response->assertOk();
        $response->assertSee('Customer');
        $response->assertSee('2 pelanggan terdaftar');
        $response->assertSee('Bu Siti');
        $response->assertSee('Warung Bu RT');
        $response->assertViewHas('customers');

        $customers = collect($response->viewData('customers'))->keyBy('name');
        $this->assertSame('none', $customers['Bu Siti']['kasbon_status']);
        $this->assertSame(250000.0, $customers['Bu Siti']['total_spent']);
        $this->assertSame('overdue', $customers['Warung Bu RT']['kasbon_status']);
        $this->assertSame(640000.0, $customers['Warung Bu RT']['unpaid_kasbon']);
    }

    public function test_kasir_can_create_update_and_delete_customer_without_sales(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $createResponse = $this->actingAs($kasir)->post(route('customers.store'), [
            'name' => 'Pak Dedi',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Anggrek No. 10',
            'notes' => 'Langganan mingguan',
        ]);

        $createResponse->assertRedirect(route('customers.index'));
        $createResponse->assertSessionHas('success');

        $customer = Customer::where('name', 'Pak Dedi')->firstOrFail();
        $this->assertSame('081234567890', $customer->phone);

        $updateResponse = $this->actingAs($kasir)->put(route('customers.update', $customer), [
            'name' => 'Pak Dedi Jaya',
            'phone' => '081234567899',
            'address' => 'Jl. Anggrek No. 12',
        ]);

        $updateResponse->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Pak Dedi Jaya',
            'phone' => '081234567899',
        ]);

        $deleteResponse = $this->actingAs($kasir)->delete(route('customers.destroy', $customer));
        $deleteResponse->assertRedirect(route('customers.index'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_customer_store_supports_json_quick_create_and_validates_phone_length(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $invalidResponse = $this->actingAs($kasir)->post(route('customers.store'), [
            'name' => 'Pelanggan Nomor Panjang',
            'phone' => '0812345678901234',
        ]);
        $invalidResponse->assertSessionHasErrors('phone');

        $jsonResponse = $this->actingAs($kasir)->postJson(route('customers.store'), [
            'name' => 'Bu Rahma',
            'phone' => '0857-1122-3344',
        ]);

        $jsonResponse->assertCreated();
        $jsonResponse->assertJsonPath('customer.name', 'Bu Rahma');
        $jsonResponse->assertJsonPath('customer.initials', 'BR');
    }

    public function test_prevents_deleting_customer_with_existing_sales(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $customer = Customer::create(['name' => 'Pak Joko']);

        Sale::create([
            'user_id' => $kasir->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 100000,
            'payment_type' => PaymentType::Langsung,
        ]);

        $response = $this->actingAs($kasir)->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $response->assertSessionHas('error');
        $this->assertModelExists($customer);
    }
}
