<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Models\Customer;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Tampilkan daftar pelanggan beserta total belanja dan status kasbon.
     */
    public function index(Request $request): View
    {
        Carbon::setLocale('id');
        $now = Carbon::now();

        $customersCollection = Customer::with(['sales' => function ($query): void {
            $query->with('payments')->orderByDesc('created_at')->orderByDesc('id');
        }])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $customersData = $customersCollection->map(function (Customer $customer) use ($now): array {
            $sales = $customer->sales;
            $txCount = $sales->count();
            $totalSpent = (float) $sales->sum('total_amount');

            $creditSales = $sales->where('payment_type', PaymentType::Kredit);
            $unpaidKasbon = (float) $creditSales->sum(fn (Sale $sale): float => $sale->remainingDebt());
            $overdueKasbon = (float) $creditSales
                ->filter(fn (Sale $sale): bool => $sale->isOverdue())
                ->sum(fn (Sale $sale): float => $sale->remainingDebt());

            $kasbonStatus = match (true) {
                $overdueKasbon > 0 => 'overdue',
                $unpaidKasbon > 0 => 'unpaid',
                default => 'none',
            };

            $recentSales = $sales->take(5)->map(fn (Sale $sale): array => [
                'id' => $sale->id,
                'nota_code' => $sale->notaCode(),
                'date_label' => $sale->created_at->translatedFormat('d M Y • H:i'),
                'total_amount' => (float) $sale->total_amount,
                'remaining_debt' => $sale->remainingDebt(),
                'badge_label' => $sale->paymentBadgeLabel(),
            ])->values()->all();

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'initials' => $customer->initials(),
                'phone' => $customer->phone,
                'formatted_phone' => $this->formatPhone($customer->phone),
                'address' => $customer->address,
                'notes' => $customer->notes,
                'transactions_count' => $txCount,
                'total_spent' => $totalSpent,
                'unpaid_kasbon' => $unpaidKasbon,
                'overdue_kasbon' => $overdueKasbon,
                'kasbon_status' => $kasbonStatus,
                'is_langganan' => $txCount >= 2,
                'is_new' => ($customer->created_at && $customer->created_at->gte($now->copy()->subDays(14))) || $txCount <= 1,
                'created_timestamp' => $customer->created_at?->timestamp ?? 0,
                'recent_sales' => $recentSales,
            ];
        })->values();

        return view('customers.index', [
            'customers' => $customersData,
            'totalCustomersCount' => $customersCollection->count(),
            'openCreateModal' => $request->query('action') === 'create',
            'initialSearch' => (string) $request->query('search', ''),
        ]);
    }

    /**
     * Simpan data pelanggan baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $normalizedPhone = $this->normalizePhone($request->input('phone'));
        $request->merge(['phone' => $normalizedPhone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:13'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'initials' => $customer->initials(),
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                    'transactions_count' => 0,
                    'is_langganan' => false,
                    'unpaid_kasbon' => 0.0,
                    'has_overdue' => false,
                ],
            ], 201);
        }

        return redirect()
            ->route('customers.index')
            ->with('success', "Pelanggan '{$customer->name}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data pelanggan yang ada.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $normalizedPhone = $this->normalizePhone($request->input('phone'));
        $request->merge(['phone' => $normalizedPhone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:13'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('customers.index')
            ->with('success', "Data pelanggan '{$customer->name}' berhasil diperbarui.");
    }

    /**
     * Hapus data pelanggan bila belum memiliki riwayat transaksi.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists()) {
            return redirect()
                ->route('customers.index')
                ->with('error', "Pelanggan '{$customer->name}' tidak dapat dihapus karena sudah memiliki riwayat transaksi.");
        }

        $name = $customer->name;
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', "Pelanggan '{$name}' berhasil dihapus.");
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone)) ?? '';

        return $cleaned === '' ? null : $cleaned;
    }

    private function formatPhone(?string $phone): string
    {
        if (! $phone) {
            return 'Tanpa No. HP';
        }

        if (preg_match('/^\d{10,13}$/', $phone) === 1) {
            return implode('-', str_split($phone, 4));
        }

        return $phone;
    }
}
