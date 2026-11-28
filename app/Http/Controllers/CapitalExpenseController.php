<?php

namespace App\Http\Controllers;

use App\Models\CapitalExpense;
use App\Models\Restock;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CapitalExpenseController extends Controller
{
    /**
     * Tampilkan halaman utama Modal & Pengeluaran khusus Admin.
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');

        $manualEntries = CapitalExpense::with('user')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        $restockEntries = Restock::with(['user', 'restockDetails'])
            ->orderByDesc('restock_date')
            ->orderByDesc('id')
            ->get();

        $totalModal = (float) $manualEntries->where('type', 'modal')->sum('amount');
        $manualPengeluaranTotal = (float) $manualEntries->where('type', 'pengeluaran')->sum('amount');
        $restockPengeluaranTotal = (float) $restockEntries->sum('total_cost');

        $totalPengeluaran = $manualPengeluaranTotal + $restockPengeluaranTotal;
        $sisaModalBersih = $totalModal - $totalPengeluaran;

        $mappedManual = $manualEntries->map(function (CapitalExpense $item): array {
            $recordedAt = $item->recorded_at ?? $item->created_at;

            return [
                'uid' => 'ce-'.$item->id,
                'id' => $item->id,
                'code' => $item->transactionCode(),
                'source' => 'manual',
                'type' => $item->type, // 'modal' | 'pengeluaran'
                'source_account' => $item->source_account ?: 'Kas Laci Toko',
                'category' => $item->category,
                'title' => $item->title ?: $item->category,
                'amount' => (float) $item->amount,
                'date_short' => $recordedAt->translatedFormat('j M Y'),
                'date_label' => $recordedAt->translatedFormat('d M Y, H:i'),
                'raw_date' => $recordedAt->format('Y-m-d'),
                'raw_month' => $recordedAt->format('Y-m'),
                'sort_ts' => $recordedAt->timestamp,
                'user_name' => $item->user?->name ?? 'Admin',
                'notes' => $item->notes,
                'detail_url' => route('expenses.show', $item),
            ];
        });

        $mappedRestocks = $restockEntries->map(function (Restock $restock): array {
            $date = $restock->restock_date
                ? $restock->restock_date->copy()->setTimeFrom($restock->created_at)
                : $restock->created_at;

            $itemsCount = $restock->restockDetails->count();

            return [
                'uid' => 'rst-'.$restock->id,
                'id' => $restock->id,
                'code' => '#RST-'.$date->format('Y').'-'.str_pad((string) $restock->id, 3, '0', STR_PAD_LEFT),
                'source' => 'restock',
                'type' => 'pengeluaran',
                'source_account' => 'Kas Toko (Restock)',
                'category' => 'Belanja Stok ('.$itemsCount.' Produk)',
                'title' => 'Belanja Stok (Restock)',
                'amount' => (float) $restock->total_cost,
                'date_short' => $date->translatedFormat('j M Y'),
                'date_label' => $date->translatedFormat('d M Y, H:i'),
                'raw_date' => $date->format('Y-m-d'),
                'raw_month' => $date->format('Y-m'),
                'sort_ts' => $date->timestamp,
                'user_name' => $restock->user?->name ?? 'Admin',
                'notes' => $restock->notes ?: 'Pembelian barang stok masuk toko.',
                'detail_url' => route('restocks.show', $restock->id),
            ];
        });

        $entries = $mappedManual
            ->concat($mappedRestocks)
            ->sortByDesc('sort_ts')
            ->values();

        $initialFilter = match ($request->query('filter')) {
            'modal' => 'modal',
            'pengeluaran' => 'pengeluaran',
            default => 'all',
        };

        return view('expenses.index', [
            'entries' => $entries,
            'totalModal' => $totalModal,
            'totalPengeluaran' => $totalPengeluaran,
            'sisaModalBersih' => $sisaModalBersih,
            'totalCatatan' => $entries->count(),
            'initialFilter' => $initialFilter,
        ]);
    }

    /**
     * Tampilkan halaman form pencatatan Modal / Pengeluaran baru.
     */
    public function create(Request $request): View
    {
        $initialType = $request->query('type') === 'pengeluaran' ? 'pengeluaran' : 'modal';

        return view('expenses.create', [
            'initialType' => $initialType,
        ]);
    }

    /**
     * Simpan catatan Modal atau Pengeluaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:modal,pengeluaran'],
            'source_account' => ['nullable', 'string', 'max:80'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:100'],
            'recorded_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $recordedAt = ! empty($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])->setTimeFrom(now())
            : now();

        if (! empty($validated['recorded_at']) && strlen(trim((string) $validated['recorded_at'])) > 10) {
            $recordedAt = Carbon::parse($validated['recorded_at']);
        }

        $title = ! empty($validated['title'])
            ? trim($validated['title'])
            : trim($validated['category']);

        $sourceAccount = ! empty($validated['source_account'])
            ? trim($validated['source_account'])
            : 'Kas Laci Toko';

        CapitalExpense::create([
            'user_id' => Auth::id() ?? 1,
            'type' => $validated['type'],
            'source_account' => $sourceAccount,
            'category' => trim($validated['category']),
            'title' => $title,
            'amount' => (float) $validated['amount'],
            'recorded_at' => $recordedAt,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        $typeLabel = $validated['type'] === 'modal' ? 'Modal Masuk' : 'Pengeluaran';

        return redirect()
            ->route('expenses.index')
            ->with('success', $typeLabel.' sebesar Rp '.number_format((float) $validated['amount'], 0, ',', '.').' berhasil dicatat.');
    }

    /**
     * Tampilkan detail transaksi Modal / Pengeluaran.
     */
    public function show(CapitalExpense $capitalExpense): View
    {
        Carbon::setLocale('id');
        $capitalExpense->load('user');

        return view('expenses.show', [
            'entry' => $capitalExpense,
        ]);
    }

    /**
     * Hapus catatan Modal atau Pengeluaran.
     */
    public function destroy(CapitalExpense $capitalExpense): RedirectResponse
    {
        $code = $capitalExpense->transactionCode();
        $capitalExpense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', "Catatan {$code} berhasil dihapus.");
    }
}
