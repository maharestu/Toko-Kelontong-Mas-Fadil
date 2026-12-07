<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourierWorkflowTest extends TestCase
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

    private function createFakeImage(string $name = 'bukti.png'): UploadedFile
    {
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        return UploadedFile::fake()->createWithContent($name, base64_decode($pngBase64));
    }

    private function createDeliveryOrder(
        User $kasir,
        ?User $courier,
        string $customerName,
        string $address,
        DeliveryStatus $status = DeliveryStatus::Menunggu,
        PaymentType $paymentType = PaymentType::Langsung,
        bool $prepaid = false,
        float $totalAmount = 182000,
        ?Carbon $timestamp = null,
    ): Delivery {
        $time = $timestamp ?? Carbon::now();
        $category = Category::firstOrCreate(['name' => 'Sembako']);
        $product = Product::firstOrCreate(
            ['name' => 'Beras Rojolele 5kg'],
            [
                'category_id' => $category->id,
                'unit' => 'krg',
                'stock' => 20,
                'current_purchase_price' => 60000,
                'current_selling_price' => $totalAmount / 2,
                'is_active' => true,
            ]
        );

        $customer = Customer::create([
            'name' => $customerName,
            'phone' => '08123456789',
            'address' => $address,
        ]);

        $sale = Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $customer->id,
            'customer_name' => $customerName,
            'order_type' => OrderType::Delivery,
            'total_amount' => $totalAmount,
            'payment_type' => $paymentType,
            'due_date' => $paymentType === PaymentType::Kredit ? $time->copy()->addDays(7)->toDateString() : null,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        SaleDetail::forceCreate([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'selling_price_snapshot' => $totalAmount / 2,
            'cost_price_snapshot' => 60000,
            'subtotal' => $totalAmount,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        if ($prepaid) {
            Payment::forceCreate([
                'sale_id' => $sale->id,
                'user_id' => $kasir->id,
                'amount' => $totalAmount,
                'payment_method' => PaymentMethod::Qris,
                'paid_at' => $time,
                'created_at' => $time,
            ]);
        }

        return Delivery::forceCreate([
            'sale_id' => $sale->id,
            'delivery_address' => $address,
            'scheduled_at' => $time,
            'status' => $status,
            'started_at' => in_array($status, [DeliveryStatus::Diantar, DeliveryStatus::Selesai], true) ? $time : null,
            'picked_up_at' => in_array($status, [DeliveryStatus::Diantar, DeliveryStatus::Selesai], true) ? $time : null,
            'completed_at' => $status === DeliveryStatus::Selesai ? $time : null,
            'courier_id' => $courier?->id,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
    }

    public function test_courier_routes_redirect_unauthenticated_users_to_login(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);
        $delivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12');

        $this->get(route('courier.deliveries.index'))->assertRedirect(route('login'));
        $this->get(route('courier.status.index'))->assertRedirect(route('login'));
        $this->post(route('courier.deliveries.claim', $delivery))->assertRedirect(route('login'));
        $this->post(route('courier.status.update', $delivery), ['action' => 'diantar'])->assertRedirect(route('login'));
        $this->post(route('courier.cash.deposit'))->assertRedirect(route('login'));
    }

    public function test_non_courier_users_cannot_access_courier_routes(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);
        $delivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12');

        foreach ([$admin, $kasir] as $user) {
            $this->actingAs($user)->get(route('courier.deliveries.index'))->assertForbidden();
            $this->actingAs($user)->get(route('courier.status.index'))->assertForbidden();
            $this->actingAs($user)->post(route('courier.deliveries.claim', $delivery))->assertForbidden();
            $this->actingAs($user)->post(route('courier.status.update', $delivery), ['action' => 'diantar'])->assertForbidden();
            $this->actingAs($user)->post(route('courier.cash.deposit'))->assertForbidden();
        }
    }

    public function test_courier_dashboard_displays_personal_delivery_metrics_and_three_tab_navigation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurirA = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);
        $kurirB = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Kurir Lain']);

        $this->createDeliveryOrder($kasir, $kurirA, 'Bu Siti', 'Jl. Mawar No. 12', DeliveryStatus::Diantar, PaymentType::Langsung, false, 182000);
        $this->createDeliveryOrder($kasir, $kurirA, 'Pak Joko', 'Jl. Kenanga No. 8', DeliveryStatus::Menunggu, PaymentType::Kredit, false, 94500);
        $completed = $this->createDeliveryOrder($kasir, $kurirA, 'Bu Rahma', 'Jl. Melati No. 7', DeliveryStatus::Selesai, PaymentType::Langsung, false, 215000);
        $completed->update(['cash_collected_amount' => 215000]);

        // Tugas kurir lain tidak boleh muncul di ringkasan kurir A
        $this->createDeliveryOrder($kasir, $kurirB, 'Pelanggan Kurir Lain', 'Jl. Jauh No. 99', DeliveryStatus::Diantar, PaymentType::Langsung, false, 500000);

        $response = $this->actingAs($kurirA)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Kurir • Rudi Hartono');
        $response->assertSee('PENGIRIMAN SAYA HARI INI');
        $response->assertSee('1 dari 3 paket');
        $response->assertSee('Sisa: 2 paket');
        $response->assertSee('215.000');
        $response->assertSee('Belum disetor ke kasir');
        $response->assertSee('Lihat Daftar Pengiriman');
        $response->assertSee('Bu Siti');
        $response->assertSee('Antrean Pengiriman');
        $response->assertSee('Pak Joko');
        $response->assertDontSee('Pelanggan Kurir Lain');
        $response->assertSee(route('courier.deliveries.index'), false);
        $response->assertSee(route('courier.status.index'), false);
        $response->assertSee('aria-label="Menu Akun"', false);
        $response->assertSee(route('profile.edit'), false);
        $response->assertSee(route('logout'), false);
        $response->assertDontSee(route('cashier.index'), false);
        $response->assertDontSee(route('products.index'), false);
    }

    public function test_courier_deliveries_page_lists_own_deliveries_and_claims_unassigned_order(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);
        $otherKurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Kurir Lain']);

        $myDelivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12', DeliveryStatus::Diantar, PaymentType::Langsung, false, 182000);
        $otherDelivery = $this->createDeliveryOrder($kasir, $otherKurir, 'Pelanggan Kurir Lain', 'Jl. Asing No. 1', DeliveryStatus::Diantar, PaymentType::Langsung, false, 99000);
        $unassigned = $this->createDeliveryOrder($kasir, null, 'Warung Bu RT', 'Jl. Anggrek Blok C', DeliveryStatus::Menunggu, PaymentType::Langsung, true, 430000);

        $response = $this->actingAs($kurir)->get(route('courier.deliveries.index'));

        $response->assertOk();
        $response->assertSee('Daftar Pengiriman');
        $response->assertSee('Cari resi #KRM');
        $response->assertSee($myDelivery->resiCode());
        $response->assertSee('Bu Siti');
        $response->assertSee('Tagih Tunai');
        $response->assertSee('1 Jenis Produk (2 Item)');
        $response->assertDontSee($otherDelivery->resiCode());
        $response->assertDontSee('Pelanggan Kurir Lain');

        // Order antar baru tanpa kurir tetap dapat diklaim lewat endpoint klaim
        $claimResponse = $this->actingAs($kurir)->post(route('courier.deliveries.claim', $unassigned));
        $claimResponse->assertRedirect(route('courier.deliveries.index'));
        $claimResponse->assertSessionHas('success');

        $this->assertDatabaseHas('deliveries', [
            'id' => $unassigned->id,
            'courier_id' => $kurir->id,
        ]);
    }

    public function test_courier_can_progress_delivery_status_with_proof_photo_and_collect_cod_cash(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 9, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);

        $delivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12, Kebayoran', DeliveryStatus::Menunggu, PaymentType::Langsung, false, 182000);

        // 1. Mulai antar
        $this->actingAs($kurir)
            ->post(route('courier.status.update', $delivery), [
                'action' => 'diantar',
                'delivery_notes' => 'Berangkat dari toko',
            ])
            ->assertRedirect(route('courier.status.index', ['delivery' => $delivery->id]))
            ->assertSessionHas('updated_delivery_receipt');

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Diantar, $delivery->status);
        $this->assertNotNull($delivery->picked_up_at);
        $this->assertNotNull($delivery->started_at);

        // 2. Tiba di lokasi (redirect langsung menampilkan konfirmasi Status Diperbarui)
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 9, 25, 0));
        $this->actingAs($kurir)
            ->followingRedirects()
            ->post(route('courier.status.update', $delivery), [
                'action' => 'tiba_di_lokasi',
            ])
            ->assertOk()
            ->assertSee('Status Diperbarui')
            ->assertSee('Kurir Tiba di Lokasi');

        $this->assertNotNull($delivery->fresh()->arrived_at);

        // 2b. Kunjungan berikutnya ke form Perbarui Status menampilkan opsi & bukti pengiriman COD
        $formResponse = $this->actingAs($kurir)->get(route('courier.status.index', ['delivery' => $delivery->id]));
        $formResponse->assertOk();
        $formResponse->assertSee('Perbarui Status');
        $formResponse->assertSee($delivery->resiCode());
        $formResponse->assertSee('Pilih Status Baru');
        $formResponse->assertSee('Terkirim');
        $formResponse->assertSee('Gagal Dikirim');
        $formResponse->assertSee('Bukti Pengiriman');
        $formResponse->assertSee('DITERIMA OLEH');
        $formResponse->assertSee('FOTO BUKTI');
        $formResponse->assertSee('Tunai Rp 182.000 sudah saya terima');
        $formResponse->assertSee('Simpan Status');

        // 3. Terkirim dengan foto bukti & penagihan COD tunai
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 9, 30, 0));
        $proofImage = $this->createFakeImage('KRM-0001_bukti.png');

        $completeResponse = $this->actingAs($kurir)
            ->followingRedirects()
            ->post(route('courier.status.update', $delivery), [
                'action' => 'terkirim',
                'recipient_name' => 'Bu Siti',
                'proof_photo' => $proofImage,
                'cash_collected' => '1',
            ]);

        $completeResponse->assertOk();
        $completeResponse->assertSee('Status Diperbarui');
        $completeResponse->assertSee('Pengiriman Terkirim');
        $completeResponse->assertSee('Tunai Diterima');
        $completeResponse->assertSee('182.000');
        $completeResponse->assertSee('1 foto terlampir');
        $completeResponse->assertSee('Ringkasan Setoran Hari Ini');
        $completeResponse->assertSee('Setor ke kasir');

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Selesai, $delivery->status);
        $this->assertSame('Bu Siti', $delivery->recipient_name);
        $this->assertNotNull($delivery->completed_at);
        $this->assertNotNull($delivery->proof_photo);
        $this->assertStringEndsWith('.webp', $delivery->proof_photo);
        $this->assertSame(182000.0, (float) $delivery->cash_collected_amount);
        Storage::disk('public')->assertExists($delivery->proof_photo);
        $proofInfo = getimagesizefromstring(Storage::disk('public')->get($delivery->proof_photo));
        $this->assertSame('image/webp', $proofInfo['mime'] ?? null);

        $this->assertDatabaseHas('payments', [
            'sale_id' => $delivery->sale_id,
            'user_id' => $kurir->id,
            'amount' => 182000,
            'payment_method' => PaymentMethod::Cash->value,
        ]);

        // Status final tidak bisa diubah ulang (cegah double payment)
        $reupdateResponse = $this->actingAs($kurir)->post(route('courier.status.update', $delivery), [
            'action' => 'terkirim',
            'cash_collected' => '1',
        ]);
        $reupdateResponse->assertRedirect(route('courier.status.index', ['delivery' => $delivery->id]));
        $reupdateResponse->assertSessionHas('error');
        $this->assertSame(1, Payment::where('sale_id', $delivery->sale_id)->count());
    }

    public function test_courier_can_mark_delivery_failed_and_confirm_cash_deposit(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 11, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);

        $delivered = $this->createDeliveryOrder($kasir, $kurir, 'Bu Rahma', 'Jl. Melati No. 7', DeliveryStatus::Selesai, PaymentType::Langsung, false, 150000);
        $delivered->update(['cash_collected_amount' => 150000]);

        $failedDelivery = $this->createDeliveryOrder($kasir, $kurir, 'Pak Hendra', 'Jl. Cempaka No. 5', DeliveryStatus::Diantar, PaymentType::Langsung, false, 128000);

        $this->actingAs($kurir)
            ->post(route('courier.status.update', $failedDelivery), [
                'action' => 'gagal',
                'delivery_notes' => 'Rumah kosong dan nomor tidak aktif',
            ])
            ->assertRedirect(route('courier.status.index', ['delivery' => $failedDelivery->id]))
            ->assertSessionHas('updated_delivery_receipt');

        $failedDelivery->refresh();
        $this->assertSame(DeliveryStatus::Dibatalkan, $failedDelivery->status);
        $this->assertSame('Rumah kosong dan nomor tidak aktif', $failedDelivery->delivery_notes);
        $this->assertSame(0, Payment::where('sale_id', $failedDelivery->sale_id)->count());

        // Konfirmasi setoran tunai ke kasir
        $this->actingAs($kurir)
            ->post(route('courier.cash.deposit'))
            ->assertRedirect();

        $this->assertNotNull($delivered->fresh()->cash_deposited_at);

        $this->actingAs($kurir)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sudah disetor ke kasir');
    }

    public function test_courier_cannot_view_or_update_another_couriers_delivery(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurirA = User::factory()->create(['role' => UserRole::Kurir]);
        $kurirB = User::factory()->create(['role' => UserRole::Kurir]);

        $deliveryB = $this->createDeliveryOrder($kasir, $kurirB, 'Pelanggan B', 'Jl. Merdeka No. 2', DeliveryStatus::Diantar);

        $this->actingAs($kurirA)
            ->get(route('courier.status.index', ['delivery' => $deliveryB->id]))
            ->assertForbidden();

        $this->actingAs($kurirA)
            ->post(route('courier.status.update', $deliveryB), ['action' => 'terkirim'])
            ->assertForbidden();

        $this->assertDatabaseHas('deliveries', [
            'id' => $deliveryB->id,
            'status' => DeliveryStatus::Diantar->value,
        ]);
    }

    public function test_courier_home_displays_info_only_status_cards_and_both_ctas_when_no_active_delivery(): void
    {
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Budi Santoso']);

        $response = $this->actingAs($kurir)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Lihat Daftar Pengiriman');
        $response->assertSee('Perbarui Status Pengiriman');
        $response->assertDontSee('Lanjutkan Pengiriman');

        $xpath = $this->createHtmlXpath($response->getContent());
        $this->assertSame(0, $xpath->query('//main//div[contains(@class,"grid-cols-3")]//a')->length);
        $this->assertSame(3, $xpath->query('//main//div[contains(@class,"grid-cols-3")]/div')->length);
        $this->assertSame(
            route('courier.deliveries.index'),
            $xpath->query('//main//a[contains(., "Lihat Daftar Pengiriman")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue
        );
        $this->assertSame(
            route('courier.status.index'),
            $xpath->query('//main//a[contains(., "Perbarui Status Pengiriman")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue
        );
    }

    public function test_courier_home_keeps_lihat_daftar_pengiriman_cta_and_links_perbarui_status_when_delivery_active(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Budi Santoso']);
        $activeDelivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12', DeliveryStatus::Diantar);

        $response = $this->actingAs($kurir)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Lihat Daftar Pengiriman');
        $response->assertSee('Perbarui Status Pengiriman');
        $response->assertSee($activeDelivery->resiCode());
        $response->assertSee('Bu Siti');
        $response->assertDontSee('Lanjutkan Pengiriman');

        $xpath = $this->createHtmlXpath($response->getContent());
        $this->assertSame(0, $xpath->query('//main//div[contains(@class,"grid-cols-3")]//a')->length);
        $this->assertSame(
            route('courier.deliveries.index'),
            $xpath->query('//main//a[contains(., "Lihat Daftar Pengiriman")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue
        );
        $this->assertSame(
            route('courier.status.index', ['delivery' => $activeDelivery->id]),
            $xpath->query('//main//a[contains(., "Perbarui Status Pengiriman")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue
        );
    }

    public function test_courier_deliveries_page_renders_deliveries_view_with_detail_drawer(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);
        $delivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12', DeliveryStatus::Diantar);

        $response = $this->actingAs($kurir)->get(route('courier.deliveries.index'));

        $response->assertOk();
        $response->assertViewIs('deliveries.index');
        $response->assertSee('Daftar Pengiriman');
        $response->assertSee('id="delivery-detail-drawer-'.$delivery->id.'"', false);
        $response->assertSee('Detail '.$delivery->resiCode());
        $response->assertSee(route('courier.status.index', ['delivery' => $delivery->id]), false);
    }

    public function test_courier_status_page_renders_empty_state_from_status_view(): void
    {
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);

        $response = $this->actingAs($kurir)->get(route('courier.status.index'));

        $response->assertOk();
        $response->assertViewIs('status.index');
        $response->assertSee('Belum Ada Pengiriman Ditugaskan');
        $response->assertSee('id="switch-delivery-modal"', false);
    }

    public function test_courier_status_page_renders_form_and_switch_modal_from_status_view(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);
        $delivery = $this->createDeliveryOrder($kasir, $kurir, 'Bu Siti', 'Jl. Mawar No. 12', DeliveryStatus::Diantar);

        $response = $this->actingAs($kurir)->get(route('courier.status.index', ['delivery' => $delivery->id]));

        $response->assertOk();
        $response->assertViewIs('status.index');
        $response->assertSee('Perbarui Status Pengiriman');
        $response->assertSee('Pilih Status Baru');
        $response->assertSee('Simpan Status');
        $response->assertSee('id="switch-delivery-modal"', false);
        $response->assertSee($delivery->resiCode());
    }

    public function test_courier_status_page_renders_receipt_confirmation_from_status_partial(): void
    {
        $kurir = User::factory()->create(['role' => UserRole::Kurir, 'name' => 'Rudi Hartono']);

        $response = $this->actingAs($kurir)
            ->withSession([
                'updated_delivery_receipt' => [
                    'delivery_id' => 1,
                    'resi_code' => '#KRM-0001',
                    'action' => 'terkirim',
                    'headline' => 'Pengiriman Terkirim',
                    'status_label' => 'TERKIRIM',
                    'status_value' => 'selesai',
                    'time_label' => '3 Des 2026, 10:00 WIB',
                    'courier_name' => 'Rudi Hartono',
                    'recipient_name' => 'Bu Siti',
                    'address' => 'Jl. Mawar No. 12',
                    'has_photo' => false,
                    'photo_url' => null,
                    'notes' => null,
                    'cash_received' => 182000.0,
                    'payment_status_label' => 'Sudah Lunas',
                    'total_amount' => 182000.0,
                ],
            ])
            ->get(route('courier.status.index'));

        $response->assertOk();
        $response->assertViewIs('status.index');
        $response->assertSee('Status Diperbarui');
        $response->assertSee('Pengiriman Terkirim');
        $response->assertSee('Ringkasan Setoran Hari Ini');
        $response->assertSee('Kembali ke Daftar Pengiriman');
    }

    private function createHtmlXpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }
}
