<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CapitalExpense;
use App\Models\Restock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapitalExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_expenses_routes_are_only_accessible_by_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->create(['role' => UserRole::Kasir]);
        $kurir = User::factory()->create(['role' => UserRole::Kurir]);

        $this->get(route('expenses.index'))->assertRedirect(route('login'));
        $this->actingAs($kasir)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($kurir)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('expenses.index'))->assertOk();
        $this->actingAs($admin)->get(route('expenses.create'))->assertOk();
    }

    public function test_admin_dashboard_links_to_modal_dan_pengeluaran_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Modal &amp; Pengeluaran', false);
        $response->assertSee(route('expenses.index'));
    }

    public function test_admin_can_record_modal_and_pengeluaran_and_view_detail(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Catat Modal Masuk Rp 8.500.000
        $this->actingAs($admin)->post(route('expenses.store'), [
            'type' => 'modal',
            'source_account' => 'Rekening Bank',
            'category' => 'Tambah Modal',
            'amount' => 8500000,
            'recorded_at' => '2026-11-25',
            'notes' => 'Suntikan modal usaha',
        ])->assertRedirect(route('expenses.index'));

        // Restock / Belanja Stok Rp 1.470.000 -> masuk ke Pengeluaran
        Restock::create([
            'user_id' => $admin->id,
            'restock_date' => '2026-11-28',
            'notes' => 'Belanja minyak',
            'total_cost' => 1470000,
        ]);

        // Catat Pengeluaran Operasional Rp 185.000 dengan Sumber Dana Rekening Bank
        $this->actingAs($admin)->post(route('expenses.store'), [
            'type' => 'pengeluaran',
            'source_account' => 'Rekening Bank',
            'category' => 'Operasional/Kemasan',
            'amount' => 185000,
            'recorded_at' => '2026-11-28',
            'notes' => 'Pembelian perlengkapan bungkus harian warung',
        ])->assertRedirect(route('expenses.index'));

        // Total Modal = 8.500.000, Total Pengeluaran = 1.655.000, Sisa Modal Bersih = 6.845.000
        $indexResponse = $this->actingAs($admin)->get(route('expenses.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('TOTAL SISA MODAL BERSIH');
        $indexResponse->assertSee('8500000');
        $indexResponse->assertSee('185000');
        $indexResponse->assertViewHas('sisaModalBersih', 6845000.0);
        $indexResponse->assertViewHas('totalModal', 8500000.0);
        $indexResponse->assertViewHas('totalPengeluaran', 1655000.0);
        $indexResponse->assertViewHas('totalCatatan', 3);
        $indexResponse->assertViewHas('entries', function ($entries) {
            $first = collect($entries)->firstWhere('category', 'Operasional/Kemasan');

            return $first !== null
                && $first['raw_date'] === '2026-11-28'
                && $first['raw_month'] === '2026-11';
        });

        // Detail halaman transaksi pengeluaran
        $expense = CapitalExpense::where('type', 'pengeluaran')->firstOrFail();
        $detailResponse = $this->actingAs($admin)->get(route('expenses.show', $expense));
        $detailResponse->assertOk();
        $detailResponse->assertSee($expense->transactionCode());
        $detailResponse->assertSee('Rekening Bank');
        $detailResponse->assertSee('Keluar (Mengurangi Modal)');
        $detailResponse->assertSee('185.000');
    }

    public function test_admin_can_delete_manual_capital_expense_entry(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $entry = CapitalExpense::create([
            'user_id' => $admin->id,
            'type' => 'pengeluaran',
            'source_account' => 'Kas Laci Toko',
            'category' => 'Listrik & Air',
            'title' => 'Token Listrik',
            'amount' => 150000,
            'recorded_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('expenses.destroy', $entry))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('capital_expenses', ['id' => $entry->id]);
    }
}
