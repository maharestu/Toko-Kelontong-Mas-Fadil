<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasbonManagementTest extends TestCase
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

    public function test_kasbon_routes_redirect_unauthenticated_users_to_login(): void
    {
        $this->get(route('kasbon.index'))->assertRedirect(route('login'));
        $this->post(route('kasbon.store'), [])->assertRedirect(route('login'));
        $this->post(route('kasbon.payments.store'), [])->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_kasbon_routes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('kasbon.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('kasbon.store'), [])->assertForbidden();
        $this->actingAs($admin)->post(route('kasbon.payments.store'), [])->assertForbidden();
    }

    public function test_dashboard_shows_modal_pengeluaran_for_admin_and_restricts_kasbon(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);

        $adminDashboard = $this->actingAs($admin)->get(route('dashboard'));
        $adminDashboard->assertOk();
        $adminDashboard->assertSee('Modal &amp; Pengeluaran', false);
        $adminDashboard->assertDontSee('Cek Kasbon');
        $adminDashboard->assertDontSee(route('kasbon.index'));

        $kasirDashboard = $this->actingAs($kasir)->get(route('dashboard'));
        $kasirDashboard->assertOk();
        $kasirDashboard->assertSee('Kasbon');
        $kasirDashboard->assertSee(route('kasbon.index'));
        $kasirDashboard->assertDontSee('Modal &amp; Pengeluaran', false);
    }

    public function test_kasbon_index_aggregates_unpaid_debts_and_overdue_count(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0));

        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $buRt = Customer::create(['name' => 'Warung Bu RT']);
        $pakJoko = Customer::create(['name' => 'Pak Joko']);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $buRt->id,
            'customer_name' => $buRt->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 400000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => '2026-11-17',
            'created_at' => Carbon::create(2026, 11, 8, 9, 0),
            'updated_at' => Carbon::create(2026, 11, 8, 9, 0),
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $buRt->id,
            'customer_name' => $buRt->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 240000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => '2026-11-22',
            'created_at' => Carbon::create(2026, 11, 10, 9, 0),
            'updated_at' => Carbon::create(2026, 11, 10, 9, 0),
        ]);

        Sale::forceCreate([
            'user_id' => $kasir->id,
            'customer_id' => $pakJoko->id,
            'customer_name' => $pakJoko->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 215000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => '2026-11-25',
            'created_at' => Carbon::create(2026, 11, 18, 9, 0),
            'updated_at' => Carbon::create(2026, 11, 18, 9, 0),
        ]);

        $response = $this->actingAs($kasir)->get(route('kasbon.index'));

        $response->assertOk();
        $response->assertSee('TOTAL KASBON BELUM LUNAS');
        $response->assertSee('855.000');
        $response->assertSee('2 pelanggan');
        $response->assertSee('1 jatuh tempo');
        $response->assertSee('Warung Bu RT');
        $response->assertSee('Pak Joko');
        $response->assertViewHas('entries');

        $entries = collect($response->viewData('entries'))->keyBy('customer_name');
        $this->assertSame(2, $entries['Warung Bu RT']['notes_count']);
        $this->assertSame(640000.0, $entries['Warung Bu RT']['remaining_debt']);
        $this->assertTrue($entries['Warung Bu RT']['is_overdue']);
        $this->assertStringContainsString('Lewat 3 hari', $entries['Warung Bu RT']['due_label']);
        $this->assertSame(1, $entries['Pak Joko']['notes_count']);
        $this->assertFalse($entries['Pak Joko']['is_overdue']);
    }

    public function test_kasir_can_record_manual_kasbon_and_allocate_fifo_payments_until_settled(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $customer = Customer::create(['name' => 'Pak Dedi']);

        $storeResponse = $this->actingAs($kasir)->post(route('kasbon.store'), [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'amount' => 100000,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $storeResponse->assertRedirect(route('kasbon.index'));
        $storeResponse->assertSessionHas('success');

        $sale1 = Sale::where('customer_id', $customer->id)->firstOrFail();

        $sale2 = Sale::create([
            'user_id' => $kasir->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'order_type' => OrderType::Direct,
            'total_amount' => 50000,
            'payment_type' => PaymentType::Kredit,
            'due_date' => now()->addDays(14)->toDateString(),
        ]);

        // Bayar Rp 120.000 -> sale1 lunas Rp 100.000, sale2 terbayar Rp 20.000 (sisa Rp 30.000)
        $partialPayment = $this->actingAs($kasir)->post(route('kasbon.payments.store'), [
            'sale_ids' => [$sale1->id, $sale2->id],
            'amount' => 120000,
            'payment_method' => PaymentMethod::Cash->value,
            'notes' => 'Cicilan pertama',
        ]);

        $partialPayment->assertRedirect(route('kasbon.index'));
        $this->assertSame(0.0, $sale1->fresh()->remainingDebt());
        $this->assertSame(30000.0, $sale2->fresh()->remainingDebt());

        // Overpayment Rp 40.000 pada sisa Rp 30.000 harus ditolak validasi
        $overpay = $this->actingAs($kasir)->post(route('kasbon.payments.store'), [
            'sale_ids' => [$sale2->id],
            'amount' => 40000,
            'payment_method' => PaymentMethod::Qris->value,
        ]);
        $overpay->assertSessionHasErrors('amount');
        $this->assertSame(30000.0, $sale2->fresh()->remainingDebt());

        // Lunasi sisa Rp 30.000 via QRIS
        $fullPayoff = $this->actingAs($kasir)->post(route('kasbon.payments.store'), [
            'sale_ids' => [$sale2->id],
            'amount' => 30000,
            'payment_method' => PaymentMethod::Qris->value,
            'notes' => 'Pelunasan',
        ]);
        $fullPayoff->assertRedirect(route('kasbon.index'));
        $this->assertSame(0.0, $sale2->fresh()->remainingDebt());
        $this->assertTrue($sale2->fresh()->isPaidOff());
    }

    public function test_kasir_can_record_kasbon_and_payment_with_custom_actual_datetime(): void
    {
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $customer = Customer::create(['name' => 'Bu Siti']);

        $recordedTime = '2026-11-20 14:30:00';
        $storeResponse = $this->actingAs($kasir)->post(route('kasbon.store'), [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'amount' => 75000,
            'due_date' => '2026-11-27',
            'recorded_at' => $recordedTime,
        ]);

        $storeResponse->assertRedirect(route('kasbon.index'));
        $sale = Sale::where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('2026-11-20 14:30:00', $sale->created_at->format('Y-m-d H:i:s'));

        $paymentTime = '2026-11-21 16:45:00';
        $paymentResponse = $this->actingAs($kasir)->post(route('kasbon.payments.store'), [
            'sale_ids' => [$sale->id],
            'amount' => 75000,
            'payment_method' => PaymentMethod::Cash->value,
            'paid_at' => $paymentTime,
            'notes' => 'Lunas pas jam 4 sore',
        ]);

        $paymentResponse->assertRedirect(route('kasbon.index'));
        $payment = $sale->payments()->firstOrFail();
        $this->assertSame('2026-11-21 16:45:00', $payment->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-21 16:45:00', $payment->created_at->format('Y-m-d H:i:s'));
    }
}
