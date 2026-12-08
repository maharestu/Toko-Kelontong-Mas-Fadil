<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Restock;
use App\Models\RestockDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function createAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    /**
     * Helper membuat dummy gambar valid tanpa membutuhkan ekstensi GD PHP.
     */
    protected function createFakeImage(string $name = 'product.png'): UploadedFile
    {
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        return UploadedFile::fake()->createWithContent($name, base64_decode($pngBase64));
    }

    public function test_product_routes_redirect_unauthenticated_users_to_login(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Pandan Wangi 5kg',
            'unit' => 'karung',
            'stock' => 15,
            'current_purchase_price' => 70000,
            'current_selling_price' => 80000,
            'is_active' => true,
        ]);

        $this->get(route('products.index'))->assertRedirect(route('login'));
        $this->get(route('products.create'))->assertRedirect(route('login'));
        $this->post(route('products.store'), ['name' => 'Produk Baru'])->assertRedirect(route('login'));
        $this->get(route('products.edit', $product))->assertRedirect(route('login'));
        $this->put(route('products.update', $product), ['name' => 'Produk Diubah'])->assertRedirect(route('login'));
        $this->delete(route('products.destroy', $product))->assertRedirect(route('login'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Beras Pandan Wangi 5kg']);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Baru']);
    }

    public function test_non_admin_users_cannot_access_or_modify_products(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Pandan Wangi 5kg',
            'unit' => 'karung',
            'stock' => 15,
            'current_purchase_price' => 70000,
            'current_selling_price' => 80000,
            'is_active' => true,
        ]);

        foreach ([UserRole::Kasir, UserRole::Kurir] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('products.index'))->assertForbidden();
            $this->actingAs($user)->get(route('products.create'))->assertForbidden();
            $this->actingAs($user)->post(route('products.store'), [
                'category_id' => $category->id,
                'name' => 'Produk Ilegal',
                'unit' => 'pcs',
                'stock' => 1,
                'current_purchase_price' => 1000,
                'current_selling_price' => 2000,
            ])->assertForbidden();
            $this->actingAs($user)->get(route('products.edit', $product))->assertForbidden();
            $this->actingAs($user)->put(route('products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Beras Diubah',
                'unit' => 'karung',
                'stock' => 10,
                'current_purchase_price' => 70000,
                'current_selling_price' => 80000,
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('products.destroy', $product))->assertForbidden();
        }

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Beras Pandan Wangi 5kg']);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Ilegal']);
    }

    public function test_bottom_navigation_shows_products_link_only_for_admin(): void
    {
        $admin = $this->createAdmin();
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('products.index'), false);

        $this->actingAs($kasir)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('products.index'), false);
    }

    public function test_renders_product_index_page_successfully(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Pandan Wangi 5kg',
            'unit' => 'karung',
            'stock' => 15,
            'current_purchase_price' => 70000,
            'current_selling_price' => 80000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertSee('Kelola Produk');
        $response->assertSee('Beras Pandan Wangi 5kg');
    }

    public function test_renders_product_create_page_successfully(): void
    {
        Category::create(['name' => 'Sembako']);

        $response = $this->actingAs($this->createAdmin())->get(route('products.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Produk Baru');
        $response->assertSee('Satuan Kemasan');
    }

    public function test_renders_product_edit_page_successfully(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Minyak Goreng Bimoli',
            'unit' => 'pouch',
            'stock' => 20,
            'current_purchase_price' => 17000,
            'current_selling_price' => 20000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.edit', $product));

        $response->assertStatus(200);
        $response->assertSee('Edit Produk');
        $response->assertSee('Minyak Goreng Bimoli');
    }

    public function test_filters_products_by_search_keyword(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Rojolele 5kg',
            'unit' => 'karung',
            'stock' => 10,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Minyak Goreng Bimoli 1L',
            'unit' => 'pouch',
            'stock' => 20,
            'current_purchase_price' => 18000,
            'current_selling_price' => 20000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index', ['search' => 'Beras']));

        $response->assertStatus(200);
        $response->assertSee('Beras Rojolele 5kg');
        $response->assertDontSee('Minyak Goreng Bimoli 1L');
    }

    public function test_filters_products_by_category_name_in_search_keyword(): void
    {
        $minuman = Category::create(['name' => 'Minuman']);
        $sembako = Category::create(['name' => 'Sembako']);

        Product::create([
            'category_id' => $minuman->id,
            'name' => 'Teh Botol Sosro',
            'unit' => 'botol',
            'stock' => 30,
            'current_purchase_price' => 3000,
            'current_selling_price' => 4500,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $sembako->id,
            'name' => 'Beras Rojolele 5kg',
            'unit' => 'karung',
            'stock' => 10,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index', ['search' => 'minum']));

        $response->assertStatus(200);
        $response->assertSee('Teh Botol Sosro');
        $response->assertDontSee('Beras Rojolele 5kg');
    }

    public function test_orders_search_results_by_name_relevance(): void
    {
        $gulaCategory = Category::create(['name' => 'Gula & Pemanis']);
        $snackCategory = Category::create(['name' => 'Snack']);

        Product::create([
            'category_id' => $gulaCategory->id,
            'name' => 'Sirup Marjan',
            'unit' => 'botol',
            'stock' => 15,
            'current_purchase_price' => 18000,
            'current_selling_price' => 22000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $snackCategory->id,
            'name' => 'Kue Gula Merah',
            'unit' => 'pack',
            'stock' => 12,
            'current_purchase_price' => 8000,
            'current_selling_price' => 10000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $gulaCategory->id,
            'name' => 'Gula Pasir Gulaku',
            'unit' => 'kg',
            'stock' => 25,
            'current_purchase_price' => 15000,
            'current_selling_price' => 17500,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $gulaCategory->id,
            'name' => 'Gula',
            'unit' => 'kg',
            'stock' => 20,
            'current_purchase_price' => 14000,
            'current_selling_price' => 16500,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index', ['search' => 'gula']));

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Gula',
            'Gula Pasir Gulaku',
            'Kue Gula Merah',
            'Sirup Marjan',
        ]);
    }

    public function test_returns_partial_html_for_ajax_search_requests(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Pandan Wangi',
            'unit' => 'karung',
            'stock' => 12,
            'current_purchase_price' => 65000,
            'current_selling_price' => 75000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('products.index', ['search' => 'Beras']));

        $response->assertStatus(200);
        $response->assertSee('Beras Pandan Wangi');
        $response->assertDontSee('Kelola Produk');
    }

    public function test_filters_products_by_category(): void
    {
        $category1 = Category::create(['name' => 'Minuman']);
        $category2 = Category::create(['name' => 'Sembako']);

        Product::create([
            'category_id' => $category1->id,
            'name' => 'Teh Botol Sosro',
            'unit' => 'botol',
            'stock' => 30,
            'current_purchase_price' => 3000,
            'current_selling_price' => 4500,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category2->id,
            'name' => 'Gula Pasir Gulaku',
            'unit' => 'pack',
            'stock' => 25,
            'current_purchase_price' => 15000,
            'current_selling_price' => 17000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index', ['category_id' => $category1->id]));

        $response->assertStatus(200);
        $response->assertSee('Teh Botol Sosro');
        $response->assertDontSee('Gula Pasir Gulaku');
    }

    public function test_filters_products_by_stock_status(): void
    {
        $category = Category::create(['name' => 'Sembako']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Habis',
            'unit' => 'karung',
            'stock' => 0,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Banyak',
            'unit' => 'karung',
            'stock' => 50,
            'current_purchase_price' => 60000,
            'current_selling_price' => 70000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->createAdmin())->get(route('products.index', ['stock_status' => 'out']));

        $response->assertStatus(200);
        $response->assertSee('Beras Habis');
        $response->assertDontSee('Beras Banyak');
    }

    public function test_stores_new_product_with_image_upload_successfully(): void
    {
        Storage::fake('public');

        $category = Category::create(['name' => 'Mie Instan']);
        $fakeImage = $this->createFakeImage('indomie.png');

        $payload = [
            'category_id' => $category->id,
            'name' => 'Indomie Goreng Spesial',
            'unit' => 'bungkus',
            'stock' => 100,
            'current_purchase_price' => 2800,
            'current_selling_price' => 3500,
            'is_active' => true,
            'image' => $fakeImage,
        ];

        $response = $this->actingAs($this->createAdmin())->post(route('products.store'), $payload);

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'Indomie Goreng Spesial',
            'stock' => 100,
        ]);

        $product = Product::where('name', 'Indomie Goreng Spesial')->first();
        $this->assertNotNull($product->image);
        $this->assertStringEndsWith('.webp', $product->image);
        Storage::disk('public')->assertExists($product->image);
        $imageInfo = getimagesizefromstring(Storage::disk('public')->get($product->image));
        $this->assertSame('image/webp', $imageInfo['mime'] ?? null);
    }

    public function test_validates_required_fields_when_storing_product(): void
    {
        $response = $this->actingAs($this->createAdmin())->post(route('products.store'), []);

        $response->assertSessionHasErrors([
            'name',
            'category_id',
            'unit',
            'stock',
            'current_purchase_price',
            'current_selling_price',
        ]);
    }

    public function test_updates_product_and_replaces_old_image(): void
    {
        Storage::fake('public');

        $category = Category::create(['name' => 'Minuman']);
        $oldImage = $this->createFakeImage('old_drink.png');
        $initialImagePath = $oldImage->store('products', 'public');

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kopi Tubruk',
            'unit' => 'sachet',
            'stock' => 40,
            'current_purchase_price' => 1200,
            'current_selling_price' => 2000,
            'is_active' => true,
            'image' => $initialImagePath,
        ]);

        Storage::disk('public')->assertExists($initialImagePath);

        $newImage = $this->createFakeImage('new_drink.png');

        $updatePayload = [
            'category_id' => $category->id,
            'name' => 'Kopi Tubruk Manis',
            'unit' => 'sachet',
            'stock' => 50,
            'current_purchase_price' => 1300,
            'current_selling_price' => 2200,
            'is_active' => true,
            'image' => $newImage,
        ];

        $response = $this->actingAs($this->createAdmin())->put(route('products.update', $product), $updatePayload);

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $product->refresh();
        $this->assertEquals('Kopi Tubruk Manis', $product->name);
        $this->assertNotEquals($initialImagePath, $product->image);

        // Pastikan gambar lama terhapus dan gambar baru tersimpan
        Storage::disk('public')->assertMissing($initialImagePath);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_deletes_product_without_transaction_history_and_cleans_up_image(): void
    {
        Storage::fake('public');

        $category = Category::create(['name' => 'Lain-lain']);
        $fakeImage = $this->createFakeImage('item.png');
        $imagePath = $fakeImage->store('products', 'public');

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lilin Putih',
            'unit' => 'batang',
            'stock' => 15,
            'current_purchase_price' => 2000,
            'current_selling_price' => 3000,
            'is_active' => true,
            'image' => $imagePath,
        ]);

        $response = $this->actingAs($this->createAdmin())->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_soft_deletes_product_with_sale_history_while_preserving_sales_and_reports(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $category = Category::create(['name' => 'Sembako']);
        $fakeImage = $this->createFakeImage('beras.png');
        $imagePath = $fakeImage->store('products', 'public');

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Beras Ramos',
            'unit' => 'kg',
            'stock' => 20,
            'current_purchase_price' => 13000,
            'current_selling_price' => 15000,
            'is_active' => true,
            'image' => $imagePath,
        ]);

        $sale = Sale::create([
            'user_id' => $kasir->id,
            'order_type' => 'direct',
            'total_amount' => 30000,
            'payment_type' => 'langsung',
        ]);

        $saleDetail = SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'selling_price_snapshot' => 15000,
            'cost_price_snapshot' => 13000,
            'subtotal' => 30000,
        ]);

        $response = $this->actingAs($admin)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
        Storage::disk('public')->assertExists($imagePath);

        $productsIndex = $this->actingAs($admin)->get(route('products.index'));
        $productsIndex->assertOk();
        $this->assertFalse($productsIndex->viewData('products')->contains('id', $product->id));

        $this->actingAs($admin)->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Beras Ramos');

        $this->actingAs($kasir)->get(route('cashier.index'))
            ->assertOk()
            ->assertDontSee('Beras Ramos');

        $this->assertSame('Beras Ramos', $saleDetail->fresh()->product?->name);

        $this->actingAs($kasir)->get(route('cashier.history'))
            ->assertOk()
            ->assertSee('Beras Ramos');

        $this->actingAs($admin)->get(route('laporan'))
            ->assertOk()
            ->assertSee('Beras Ramos');
    }

    public function test_soft_deletes_product_with_restock_history_while_preserving_restock_details(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral 600ml',
            'unit' => 'botol',
            'stock' => 24,
            'current_purchase_price' => 2000,
            'current_selling_price' => 3500,
            'is_active' => true,
        ]);

        $restock = Restock::create([
            'user_id' => $admin->id,
            'restock_date' => now()->toDateString(),
            'notes' => 'Kulakan rutin',
            'total_cost' => 48000,
        ]);

        $restockDetail = RestockDetail::create([
            'restock_id' => $restock->id,
            'product_id' => $product->id,
            'quantity' => 24,
            'purchase_price' => 2000,
            'selling_price' => 3500,
            'subtotal' => 48000,
        ]);

        $response = $this->actingAs($admin)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
        $this->assertSame('Air Mineral 600ml', $restockDetail->fresh()->product?->name);
    }

    public function test_stores_updates_and_deletes_product_image_on_supabase_disk(): void
    {
        config([
            'filesystems.product_disk' => 'supabase',
            'filesystems.disks.supabase.url' => 'https://example.supabase.co/storage/v1/object/public/products',
        ]);
        Storage::fake('supabase');

        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Minuman']);
        $image = $this->createFakeImage('teh_botol.png');

        $this->actingAs($admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Teh Botol Sosro',
            'unit' => 'botol',
            'stock' => 24,
            'current_purchase_price' => 3000,
            'current_selling_price' => 4500,
            'is_active' => true,
            'image' => $image,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Teh Botol Sosro')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->image);
        $this->assertStringEndsWith('.webp', $product->image);
        Storage::disk('supabase')->assertExists($product->image);
        $imageInfo = getimagesizefromstring(Storage::disk('supabase')->get($product->image));
        $this->assertSame('image/webp', $imageInfo['mime'] ?? null);
        $this->assertSame(Storage::disk('supabase')->url($product->image), $product->image_url);

        $oldImagePath = $product->image;
        $newImage = $this->createFakeImage('teh_botol_baru.png');

        $this->actingAs($admin)->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Teh Botol Sosro 350ml',
            'unit' => 'botol',
            'stock' => 30,
            'current_purchase_price' => 3000,
            'current_selling_price' => 5000,
            'is_active' => true,
            'image' => $newImage,
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        Storage::disk('supabase')->assertMissing($oldImagePath);
        Storage::disk('supabase')->assertExists($product->image);

        $currentImagePath = $product->image;
        $this->actingAs($admin)->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        Storage::disk('supabase')->assertMissing($currentImagePath);
    }
}
