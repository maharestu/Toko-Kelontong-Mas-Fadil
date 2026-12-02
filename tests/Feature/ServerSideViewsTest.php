<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderType;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CashierCartService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServerSideViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_session_cart_endpoints_require_authentication_and_cashier_or_admin_role(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras 5kg',
            'unit' => 'krg',
            'stock' => 5,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);

        $this->post(route('cashier.cart.add', $product))->assertRedirect(route('login'));
        $this->post(route('cashier.cart.decrease', $product))->assertRedirect(route('login'));
        $this->post(route('cashier.cart.clear'))->assertRedirect(route('login'));
        $this->post(route('cashier.cart.preferences'))->assertRedirect(route('login'));
        $this->post(route('cashier.cart.quick-customer'))->assertRedirect(route('login'));

        $kurir = User::factory()->create(['role' => UserRole::Kurir]);
        $this->actingAs($kurir)->post(route('cashier.cart.add', $product))->assertForbidden();
        $this->actingAs($kurir)->post(route('cashier.cart.clear'))->assertForbidden();
        $this->actingAs($kurir)->post(route('cashier.cart.preferences'))->assertForbidden();
    }

    public function test_kasir_session_cart_add_decrease_clear_and_checkout_clears_session(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Teh Kotak 300ml',
            'unit' => 'pcs',
            'stock' => 2,
            'current_purchase_price' => 3000,
            'current_selling_price' => 4500,
            'is_active' => true,
        ]);

        // Tambah 3 kali pada stok 2 -> harus dibatasi maksimal 2
        $this->actingAs($kasir)->post(route('cashier.cart.add', $product), ['redirect_to' => 'index'])
            ->assertRedirect(route('cashier.index'));
        $this->actingAs($kasir)->post(route('cashier.cart.add', $product), ['redirect_to' => 'index'])
            ->assertRedirect(route('cashier.index'));
        $this->actingAs($kasir)->post(route('cashier.cart.add', $product), ['redirect_to' => 'index'])
            ->assertRedirect(route('cashier.index'));

        $this->assertSame(2, CashierCartService::totalItemCount($kasir->id));

        $indexResponse = $this->actingAs($kasir)->get(route('cashier.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('2 di keranjang');
        $indexResponse->assertSee('9.000');

        // Kurangi 1 unit dari keranjang
        $this->actingAs($kasir)->post(route('cashier.cart.decrease', $product), ['redirect_to' => 'cart'])
            ->assertRedirect(route('cashier.cart'));

        $this->assertSame(1, CashierCartService::totalItemCount($kasir->id));

        $cartResponse = $this->actingAs($kasir)->get(route('cashier.cart'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Teh Kotak 300ml');
        $cartResponse->assertSee('4.500');

        // Checkout harus mengosongkan keranjang sesi
        $this->actingAs($kasir)->post(route('cashier.store'), [
            'redirect_to' => 'cart',
            'customer_type' => 'umum',
            'order_type' => 'direct',
            'payment_type' => 'langsung',
            'payment_method' => 'cash',
            'paid_amount' => 5000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('cashier.cart'));

        $this->assertSame(0, CashierCartService::totalItemCount($kasir->id));

        // Tambah lagi lalu kosongkan lewat tombol Kosongkan
        $this->actingAs($kasir)->post(route('cashier.cart.add', $product), ['redirect_to' => 'index']);
        $this->assertSame(1, CashierCartService::totalItemCount($kasir->id));

        $this->actingAs($kasir)->post(route('cashier.cart.clear'))
            ->assertRedirect(route('cashier.cart'));
        $this->assertSame(0, CashierCartService::totalItemCount($kasir->id));
    }

    public function test_kasir_can_update_cart_preferences_and_quick_create_customer(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $this->actingAs($kasir)->post(route('cashier.cart.preferences'), [
            'order_type' => 'delivery',
            'delivery_address' => 'Jl. Kenanga No. 10',
            'payment_mode' => 'kasbon',
        ])->assertRedirect(route('cashier.cart'));

        $invalidQuick = $this->actingAs($kasir)->post(route('cashier.cart.quick-customer'), [
            'name' => 'Pelanggan Invalid',
            'phone' => '0812345678901234',
        ]);
        $invalidQuick->assertRedirect(route('cashier.cart'));
        $invalidQuick->assertSessionHasErrors('phone');
        $invalidQuick->assertSessionHas('open_customer_drawer', true);
        $invalidQuick->assertSessionHas('open_quick_add', true);

        $validQuick = $this->actingAs($kasir)->post(route('cashier.cart.quick-customer'), [
            'name' => 'Bu Dewi',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Melati No. 8',
        ]);
        $validQuick->assertRedirect(route('cashier.cart'));
        $validQuick->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'name' => 'Bu Dewi',
            'phone' => '081234567890',
        ]);

        $cartResponse = $this->actingAs($kasir)->get(route('cashier.cart'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Bu Dewi');
        $cartResponse->assertSee('ANTAR / TITIP');
    }

    public function test_cashier_index_and_history_support_server_side_search_and_filters(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $catA = Category::create(['name' => 'Sembako']);
        $catB = Category::create(['name' => 'Minuman']);

        Product::create([
            'category_id' => $catA->id,
            'name' => 'Beras Ramos 5kg',
            'unit' => 'krg',
            'stock' => 10,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $catB->id,
            'name' => 'Kopi Sachet',
            'unit' => 'pcs',
            'stock' => 15,
            'current_purchase_price' => 1500,
            'current_selling_price' => 2500,
            'is_active' => true,
        ]);

        $filteredCatalog = $this->actingAs($kasir)->get(route('cashier.index', [
            'category_id' => $catB->id,
            'search' => 'Kopi',
        ]));
        $filteredCatalog->assertOk();
        $filteredCatalog->assertSee('Kopi Sachet');
        $filteredCatalog->assertDontSee('Beras Ramos 5kg');

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_name' => 'Pembeli Tunai',
            'order_type' => OrderType::Direct,
            'total_amount' => 25000,
            'payment_type' => PaymentType::Langsung,
            'created_at' => Carbon::today()->setTime(9, 0),
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_name' => 'Pembeli Kasbon',
            'order_type' => OrderType::Direct,
            'total_amount' => 45000,
            'payment_type' => PaymentType::Kredit,
            'created_at' => Carbon::yesterday()->setTime(15, 0),
        ]);

        $kasbonHistory = $this->actingAs($kasir)->get(route('cashier.history', [
            'filter' => 'kasbon',
            'search' => 'Kasbon',
        ]));
        $kasbonHistory->assertOk();
        $kasbonHistory->assertSee('Pembeli Kasbon');
        $kasbonHistory->assertDontSee('Pembeli Tunai');
    }

    public function test_courier_deliveries_supports_server_side_filter_search_and_sort(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);

        $this->createDeliveryForTest($kasir, $kurir, 'Zara Putri', 'Jl. Anggrek', DeliveryStatus::Menunggu);
        $this->createDeliveryForTest($kasir, $kurir, 'Andi Wijaya', 'Jl. Melati', DeliveryStatus::Selesai);

        $filtered = $this->actingAs($kurir)->get(route('courier.deliveries.index', [
            'status' => 'terkirim',
            'search' => 'Andi',
            'sort' => 'name',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('Andi Wijaya');
        $filtered->assertDontSee('Zara Putri');
        $filtered->assertSee('Urutan:');
        $filtered->assertSee('Nama A-Z');
    }

    public function test_kasbon_and_customers_support_server_side_search_and_filters(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $buRt = Customer::create(['name' => 'Warung Bu RT', 'phone' => '081234567890']);
        $pakSlamet = Customer::create(['name' => 'Pak Slamet', 'phone' => '089876543210']);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $buRt->id,
            'customer_name' => $buRt->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 100000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => Carbon::yesterday()->toDateString(),
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $pakSlamet->id,
            'customer_name' => $pakSlamet->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 50000,
            'payment_type' => PaymentType::Langsung,
        ]);

        $kasbonResponse = $this->actingAs($kasir)->get(route('kasbon.index', [
            'filter' => 'overdue',
            'search' => 'Bu RT',
        ]));
        $kasbonResponse->assertOk();
        $kasbonResponse->assertSee('Warung Bu RT');
        $kasbonResponse->assertViewHas(
            'entries',
            fn ($entries): bool => $entries->count() === 1 && $entries->first()['customer_name'] === 'Warung Bu RT'
        );

        $customersResponse = $this->actingAs($kasir)->get(route('customers.index', [
            'filter' => 'kasbon',
            'search' => 'Bu RT',
            'sort' => 'spent',
        ]));
        $customersResponse->assertOk();
        $customersResponse->assertSee('Warung Bu RT');
        $customersResponse->assertDontSee('Pak Slamet');
        $customersResponse->assertViewHas(
            'customers',
            fn ($customers): bool => $customers->count() === 1 && $customers->first()['name'] === 'Warung Bu RT'
        );
    }

    public function test_customer_create_and_edit_pages_render_and_enforce_authorization(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);
        $customer = Customer::create([
            'name' => 'Bu Ani',
            'phone' => '081234567890',
            'address' => 'Jl. Anggrek No. 1',
            'notes' => 'Langganan',
        ]);

        $this->get(route('customers.create'))->assertRedirect(route('login'));
        $this->get(route('customers.edit', $customer))->assertRedirect(route('login'));

        $this->actingAs($kurir)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($kurir)->get(route('customers.edit', $customer))->assertForbidden();

        $this->actingAs($kasir)
            ->get(route('customers.index', ['action' => 'create']))
            ->assertRedirect(route('customers.create'));

        $createResponse = $this->actingAs($kasir)->get(route('customers.create'));
        $createResponse->assertOk();
        $createResponse->assertViewIs('customers.create');
        $createResponse->assertSee('Tambah Kustomer Baru');
        $createResponse->assertSee(route('customers.store'), false);

        $editResponse = $this->actingAs($kasir)->get(route('customers.edit', $customer));
        $editResponse->assertOk();
        $editResponse->assertViewIs('customers.update');
        $editResponse->assertSee('Edit Data Kustomer');
        $editResponse->assertSee('Bu Ani');
        $editResponse->assertSee('081234567890');
        $editResponse->assertSee(route('customers.update', $customer), false);
    }

    private function createDeliveryForTest(
        User $kasir,
        User $kurir,
        string $customerName,
        string $address,
        DeliveryStatus $status,
    ): Delivery {
        $sale = Sale::create([
            'user_id' => $kasir->id,
            'customer_name' => $customerName,
            'order_type' => OrderType::Delivery,
            'total_amount' => 50000,
            'payment_type' => PaymentType::Langsung,
        ]);

        return Delivery::create([
            'sale_id' => $sale->id,
            'delivery_address' => $address,
            'scheduled_at' => now(),
            'status' => $status,
            'courier_id' => $kurir->id,
            'completed_at' => $status === DeliveryStatus::Selesai ? now() : null,
        ]);
    }
}
