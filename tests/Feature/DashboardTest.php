<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_displays_zero_metrics_without_dummy_fallback_when_database_is_empty(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('0 nota');
        $response->assertSee('Margin efektif 0%');
        $response->assertSee('Semua stok produk aman');
        $response->assertSee(route('cashier.index'), false);
        $response->assertSee(route('restocks.index'), false);
        $response->assertSee('Belum ada pengingat baru.');

        $response->assertDontSee('3.482.500');
        $response->assertDontSee('68 nota');
        $response->assertDontSee('612.000');
        $response->assertDontSee('2.950.000');
        $response->assertDontSee('Beras Ramos Setra 5kg');
    }

    public function test_admin_dashboard_has_profile_menu_and_critical_stock_notification(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::create(['name' => 'Sembako']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Stok Kritis',
            'unit' => 'pcs',
            'stock' => 3,
            'current_purchase_price' => 5000,
            'current_selling_price' => 7000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('aria-label="Notifikasi"', false);
        $response->assertSee('aria-label="Menu Akun"', false);
        $response->assertSee(route('profile.edit'), false);
        $response->assertSee(route('logout'), false);
        $response->assertSee('1 Produk Stok Kritis', false);
        $response->assertSee(route('restocks.index'), false);
    }

    public function test_dashboard_calculates_real_sales_growth_and_counts_all_critical_products(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 10, 0, 0));

        $user = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Pandan 5kg',
            'unit' => 'krg',
            'stock' => 25,
            'current_purchase_price' => 55000,
            'current_selling_price' => 75000,
            'is_active' => true,
        ]);

        // 6 produk aktif stok kritis (<= 5) + 1 produk nonaktif (tidak boleh dihitung)
        for ($i = 1; $i <= 6; $i++) {
            Product::create([
                'category_id' => $category->id,
                'name' => "Produk Kritis {$i}",
                'unit' => 'pcs',
                'stock' => $i <= 5 ? $i : 5,
                'current_purchase_price' => 5000,
                'current_selling_price' => 7000,
                'is_active' => true,
            ]);
        }

        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Kritis Nonaktif',
            'unit' => 'pcs',
            'stock' => 1,
            'current_purchase_price' => 5000,
            'current_selling_price' => 7000,
            'is_active' => false,
        ]);

        // Penjualan kemarin: Rp 100.000
        $yesterdaySale = Sale::forceCreate([
            'user_id' => $user->id,
            'customer_name' => 'Pelanggan Kemarin',
            'order_type' => OrderType::Direct,
            'total_amount' => 100000,
            'payment_type' => PaymentType::Langsung,
            'created_at' => Carbon::yesterday()->setTime(14, 0),
            'updated_at' => Carbon::yesterday()->setTime(14, 0),
        ]);

        SaleDetail::forceCreate([
            'sale_id' => $yesterdaySale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'selling_price_snapshot' => 100000,
            'cost_price_snapshot' => 80000,
            'subtotal' => 100000,
            'created_at' => Carbon::yesterday()->setTime(14, 0),
            'updated_at' => Carbon::yesterday()->setTime(14, 0),
        ]);

        // Penjualan hari ini: Rp 150.000 (2 nota), modal Rp 110.000 -> laba Rp 40.000, growth +50%
        $todaySale = Sale::forceCreate([
            'user_id' => $user->id,
            'customer_name' => 'Pelanggan Hari Ini',
            'order_type' => OrderType::Direct,
            'total_amount' => 150000,
            'payment_type' => PaymentType::Langsung,
            'created_at' => Carbon::today()->setTime(9, 30),
            'updated_at' => Carbon::today()->setTime(9, 30),
        ]);

        SaleDetail::forceCreate([
            'sale_id' => $todaySale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'selling_price_snapshot' => 75000,
            'cost_price_snapshot' => 55000,
            'subtotal' => 150000,
            'created_at' => Carbon::today()->setTime(9, 30),
            'updated_at' => Carbon::today()->setTime(9, 30),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('150.000');
        $response->assertSee('1 nota');
        $response->assertSee('40.000');
        $response->assertSee('+50% vs kemarin');
        $response->assertSee('6 Kritis');
        $response->assertDontSee('Produk Kritis Nonaktif');
    }

    public function test_kasir_dashboard_renders_personal_sales_and_kasir_navigation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 10, 0, 0));

        $kasir = User::factory()->create([
            'role' => UserRole::Kasir,
            'name' => 'Siti Aminah',
        ]);
        $otherKasir = User::factory()->create([
            'role' => UserRole::Kasir,
            'name' => 'Kasir Lain',
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_name' => 'Bu Siti',
            'order_type' => OrderType::Direct,
            'total_amount' => 182000,
            'payment_type' => PaymentType::Langsung,
            'created_at' => Carbon::today()->setTime(9, 15),
            'updated_at' => Carbon::today()->setTime(9, 15),
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_name' => 'Pak Joko',
            'order_type' => OrderType::Direct,
            'total_amount' => 215000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => Carbon::today()->addDays(7),
            'created_at' => Carbon::today()->setTime(9, 45),
            'updated_at' => Carbon::today()->setTime(9, 45),
        ]);

        // Transaksi kasir lain tidak boleh masuk ke ringkasan "HANYA TRANSAKSI ANDA"
        Sale::forceCreate([
            'user_id' => $otherKasir->id,
            'customer_name' => 'Pembeli Kasir Lain',
            'order_type' => OrderType::Direct,
            'total_amount' => 500000,
            'payment_type' => PaymentType::Langsung,
            'created_at' => Carbon::today()->setTime(9, 50),
            'updated_at' => Carbon::today()->setTime(9, 50),
        ]);

        $response = $this->actingAs($kasir)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('PENJUALAN SAYA HARI INI');
        $response->assertSee('397.000');
        $response->assertSee('2 nota');
        $response->assertSee('182.000');
        $response->assertSee('215.000');
        $response->assertSee('Mulai Transaksi Baru');
        $response->assertSee('Bu Siti');
        $response->assertDontSee('Pembeli Kasir Lain');
        $response->assertSee(route('cashier.cart'), false);
        $response->assertSee(route('customers.index'), false);
        $response->assertSee(route('kasbon.index'), false);
        $response->assertSee('aria-label="Menu Akun"', false);
        $response->assertSee(route('profile.edit'), false);
        $response->assertSee(route('logout'), false);
    }
}
