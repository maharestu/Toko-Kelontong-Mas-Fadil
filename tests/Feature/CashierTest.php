<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\MovementType;
use App\Enums\OrderType;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_cashier_page_redirects_unauthenticated_user_to_login(): void
    {
        $response = $this->get(route('cashier.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_cashier_index_page_can_be_rendered_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Beras & Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Ramos Setra 5kg',
            'unit' => 'krg',
            'stock' => 15,
            'current_purchase_price' => 64000,
            'current_selling_price' => 72000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('cashier.index'));

        $response->assertStatus(200);
        $response->assertSee('Kasir');
        $response->assertSee('Beras &amp; Sembako', false);
        $response->assertSee('Beras Ramos Setra 5kg');
        $response->assertSee('Tap Cepat');
    }

    public function test_cashier_can_process_direct_cash_transaction_and_decrements_stock(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Minyak Goreng Tropical 2L',
            'unit' => 'btl',
            'stock' => 8,
            'current_purchase_price' => 32000,
            'current_selling_price' => 38000,
            'is_active' => true,
        ]);

        $payload = [
            'customer_type' => 'umum',
            'customer_name' => 'Pak Rudi',
            'order_type' => 'direct',
            'payment_type' => 'langsung',
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('cashier.store'), $payload);

        $response->assertRedirect(route('cashier.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('sale_receipt');

        $this->assertDatabaseHas('sales', [
            'customer_name' => 'Pak Rudi',
            'order_type' => OrderType::Direct->value,
            'payment_type' => PaymentType::Langsung->value,
            'total_amount' => 38000,
        ]);

        $this->assertDatabaseHas('sale_details', [
            'product_id' => $product->id,
            'quantity' => 1,
            'selling_price_snapshot' => 38000,
            'subtotal' => 38000,
        ]);

        // Pastikan stok produk berkurang dari 8 menjadi 7
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 7,
        ]);

        // Pastikan ada mutasi stok jenis sale
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_change' => -1,
            'movement_type' => MovementType::Sale->value,
        ]);
    }

    public function test_cashier_can_process_credit_transaction_for_registered_customer(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create([
            'name' => 'Ibu RT Endang',
            'phone' => '081234567890',
        ]);
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Gula Pasir Gulaku 1kg',
            'unit' => 'bks',
            'stock' => 24,
            'current_purchase_price' => 14000,
            'current_selling_price' => 17500,
            'is_active' => true,
        ]);

        $payload = [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'order_type' => 'direct',
            'payment_type' => 'kredit',
            'due_date' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('cashier.store'), $payload);

        $response->assertRedirect(route('cashier.index'));
        $this->assertDatabaseHas('sales', [
            'customer_id' => $customer->id,
            'customer_name' => 'Ibu RT Endang',
            'order_type' => OrderType::Direct->value,
            'payment_type' => PaymentType::Kredit->value,
            'total_amount' => 35000,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 22,
        ]);
    }

    public function test_cart_page_redirects_unauthenticated_user_to_login(): void
    {
        $this->get(route('cashier.cart'))->assertRedirect(route('login'));
        $this->get(route('cashier.history'))->assertRedirect(route('login'));
    }

    public function test_cart_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => UserRole::Kasir]);
        Customer::create(['name' => 'Bu Siti', 'phone' => '081234567890']);

        $response = $this->actingAs($user)->get(route('cashier.cart'));

        $response->assertOk();
        $response->assertSee('Keranjang');
        $response->assertSee('METODE PEMBAYARAN');
        $response->assertSee('Lanjut ke Pembayaran');
        $response->assertSee('Bu Siti');
    }

    public function test_cart_page_renders_customer_and_payment_drawers_from_cart_views(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $customer = Customer::create(['name' => 'Pak Joko', 'phone' => '081234567891']);
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral 600ml',
            'unit' => 'btl',
            'stock' => 20,
            'current_purchase_price' => 2000,
            'current_selling_price' => 3500,
            'is_active' => true,
        ]);

        $this->actingAs($kasir)->post(route('cashier.cart.add', $product), ['redirect_to' => 'cart']);
        $this->actingAs($kasir)->post(route('cashier.cart.preferences'), [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'payment_mode' => 'nontunai',
        ]);

        $nonTunaiResponse = $this->actingAs($kasir)->get(route('cashier.cart'));

        $nonTunaiResponse->assertOk();
        $nonTunaiResponse->assertViewIs('cart.index');
        $nonTunaiResponse->assertSee('id="customer-drawer"', false);
        $nonTunaiResponse->assertSee('id="payment-drawer"', false);
        $nonTunaiResponse->assertSee('METODE PEMBAYARAN NON-TUNAI');
        $nonTunaiResponse->assertSee('Transfer Bank');

        $this->actingAs($kasir)->post(route('cashier.cart.preferences'), [
            'payment_mode' => 'kasbon',
        ]);

        $kasbonResponse = $this->actingAs($kasir)->get(route('cashier.cart'));

        $kasbonResponse->assertOk();
        $kasbonResponse->assertViewIs('cart.index');
        $kasbonResponse->assertSee('Jatuh Tempo Kasbon');
        $kasbonResponse->assertSee('Catat Sebagai Kasbon');
    }

    public function test_checkout_from_cart_redirects_to_cart_and_creates_delivery_record(): void
    {
        $user = User::factory()->create(['role' => UserRole::Kasir]);
        $customer = Customer::create([
            'name' => 'Pak Slamet',
            'phone' => '081234567802',
            'address' => 'Jl. Mawar No. 5',
        ]);
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Rojolele 5kg',
            'unit' => 'krg',
            'stock' => 10,
            'current_purchase_price' => 64000,
            'current_selling_price' => 72000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('cashier.store'), [
            'redirect_to' => 'cart',
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'order_type' => 'delivery',
            'delivery_address' => 'Jl. Mawar No. 5',
            'payment_type' => 'langsung',
            'payment_method' => 'qris',
            'paid_amount' => 144000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $response->assertRedirect(route('cashier.cart'));
        $response->assertSessionHas('sale_receipt');

        $sale = Sale::firstOrFail();
        $this->assertDatabaseHas('deliveries', [
            'sale_id' => $sale->id,
            'delivery_address' => 'Jl. Mawar No. 5',
        ]);
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'amount' => 144000,
            'payment_method' => 'qris',
        ]);
    }

    public function test_kasir_history_page_shows_only_authenticated_cashiers_sales(): void
    {
        $kasirA = User::factory()->create(['role' => UserRole::Kasir]);
        $kasirB = User::factory()->create(['role' => UserRole::Kasir]);

        Sale::create([
            'user_id' => $kasirA->id,
            'customer_name' => 'Pembeli Kasir A',
            'order_type' => OrderType::Direct,
            'total_amount' => 50000,
            'payment_type' => PaymentType::Langsung,
        ]);

        Sale::create([
            'user_id' => $kasirB->id,
            'customer_name' => 'Pembeli Kasir B',
            'order_type' => OrderType::Direct,
            'total_amount' => 75000,
            'payment_type' => PaymentType::Langsung,
        ]);

        $response = $this->actingAs($kasirA)->get(route('cashier.history'));

        $response->assertOk();
        $response->assertViewIs('history.index');
        $response->assertSee('Riwayat Nota');
        $response->assertSee('Pembeli Kasir A');
        $response->assertDontSee('Pembeli Kasir B');
    }

    public function test_receipt_modal_marks_receipt_data_printable_and_excludes_action_buttons(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $response = $this->actingAs($kasir)
            ->withSession([
                'sale_receipt' => [
                    'sale_id' => 12,
                    'nota_code' => '#KSR-0012',
                    'customer_name' => 'Bu Sari',
                    'total_amount' => 35000,
                    'paid_amount' => 50000,
                    'change' => 15000,
                    'item_count' => 2,
                    'total_qty' => 3,
                    'payment_type' => 'langsung',
                    'payment_method_label' => 'Tunai',
                    'due_date' => null,
                ],
            ])
            ->get(route('cashier.index'));

        $response->assertOk();
        $response->assertSee('id="receipt-print-root"', false);
        $response->assertSee('data-receipt-printable', false);
        $response->assertSee('Nota #KSR-0012 telah dicatat.');
        $response->assertSee('Bu Sari');
        $response->assertSee('data-receipt-ignore class="grid grid-cols-2 gap-2 pt-1 print:hidden"', false);
        $response->assertSee('onclick="printReceipt(this)"', false);
    }

    public function test_sale_detail_drawer_marks_receipt_data_printable_and_excludes_buttons(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        Sale::create([
            'user_id' => $kasir->id,
            'customer_name' => 'Pak Budi',
            'order_type' => OrderType::Direct,
            'total_amount' => 45000,
            'payment_type' => PaymentType::Langsung,
        ]);

        Sale::create([
            'user_id' => $kasir->id,
            'customer_name' => 'Bu Tini',
            'order_type' => OrderType::Direct,
            'total_amount' => 60000,
            'payment_type' => PaymentType::Kredit,
        ]);

        $response = $this->actingAs($kasir)->get(route('cashier.history'));

        $response->assertOk();
        $response->assertViewIs('history.index');
        $response->assertSee('id="receipt-print-root"', false);
        $response->assertSee('data-receipt-printable', false);
        $response->assertSee('data-receipt-scroll', false);
        $response->assertSee('data-receipt-summary', false);
        $response->assertSee('data-receipt-summary-label', false);
        $response->assertSee('data-receipt-ignore class="print:hidden', false);
        $response->assertSee('onclick="printReceipt(this)"', false);
    }

    public function test_delivery_order_requires_delivery_address(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Gula Pasir 1kg',
            'unit' => 'bks',
            'stock' => 10,
            'current_purchase_price' => 14000,
            'current_selling_price' => 17000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->post(route('cashier.store'), [
            'customer_type' => 'umum',
            'customer_name' => 'Pelanggan Delivery',
            'order_type' => 'delivery',
            'delivery_address' => '',
            'payment_type' => 'langsung',
            'payment_method' => 'cash',
            'paid_amount' => 17000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('delivery_address');
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_cashier_can_create_cod_delivery_and_assign_courier_end_to_end(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Kurir Andi']);
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Minyak Goreng 2L',
            'unit' => 'btl',
            'stock' => 10,
            'current_purchase_price' => 32000,
            'current_selling_price' => 38000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->post(route('cashier.store'), [
            'redirect_to' => 'cart',
            'customer_type' => 'umum',
            'customer_name' => 'Bu Ani',
            'order_type' => 'delivery',
            'delivery_address' => 'Jl. Melati No. 8',
            'courier_id' => $kurir->id,
            'payment_type' => 'langsung',
            'is_cod' => '1',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertRedirect(route('cashier.cart'));
        $response->assertSessionHas('success');

        $sale = Sale::firstOrFail();
        $delivery = Delivery::firstOrFail();

        $this->assertSame(OrderType::Delivery, $sale->order_type);
        $this->assertSame(0.0, $sale->paidAmount());
        $this->assertSame($kurir->id, $delivery->courier_id);
        $this->assertSame(DeliveryStatus::Menunggu, $delivery->status);
        $this->assertTrue($delivery->requiresCashCollection());

        // Kurir menyelesaikan pengiriman dan menagih tunai COD
        $courierResp = $this->actingAs($kurir)->post(route('courier.status.update', $delivery), [
            'action' => 'terkirim',
            'recipient_name' => 'Bu Ani',
            'cash_collected' => '1',
        ]);

        $courierResp->assertRedirect(route('courier.status.index', ['delivery' => $delivery->id]));
        $delivery->refresh();

        $this->assertSame(DeliveryStatus::Selesai, $delivery->status);
        $this->assertSame(38000.0, (float) $delivery->cash_collected_amount);
        $this->assertSame(38000.0, $sale->fresh()->paidAmount());

        // Kurir menyetor uang COD ke kasir
        $depositResp = $this->actingAs($kurir)->post(route('courier.cash.deposit'));
        $depositResp->assertRedirect();
        $this->assertNotNull($delivery->fresh()->cash_deposited_at);
    }

    public function test_cashier_cart_renders_delivery_and_cod_controls(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $response = $this->actingAs($kasir)->get(route('cashier.cart'));

        $response->assertOk();
        $response->assertSee('Antar Kurir');
        $response->assertSee('cart-delivery-address-input', false);
        $response->assertSee('cart-courier-select', false);
        $response->assertSee('COD (Kurir)');
    }
}
