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
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->query('action') === 'create') {
            return redirect()->route('customers.create');
        }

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
                'formatted_phone' => Customer::formatPhone($customer->phone),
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

        $search = trim($request->string('search')->toString());
        $filter = match ($request->query('filter')) {
            'langganan', 'kasbon', 'baru' => (string) $request->query('filter'),
            default => 'all',
        };
        $sortBy = match ($request->query('sort')) {
            'spent', 'name' => (string) $request->query('sort'),
            default => 'newest',
        };

        $filteredCustomers = $customersData->filter(function (array $c) use ($search, $filter): bool {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $hitName = str_contains(mb_strtolower($c['name']), $needle);
                $hitPhone = ($c['phone'] && str_contains(mb_strtolower($c['phone']), $needle))
                    || str_contains(mb_strtolower($c['formatted_phone']), $needle);
                if (! $hitName && ! $hitPhone) {
                    return false;
                }
            }

            return match ($filter) {
                'langganan' => (bool) $c['is_langganan'],
                'kasbon' => $c['unpaid_kasbon'] > 0,
                'baru' => (bool) $c['is_new'],
                default => true,
            };
        });

        if ($sortBy === 'spent') {
            $filteredCustomers = $filteredCustomers->sortByDesc('total_spent');
        } elseif ($sortBy === 'name') {
            $filteredCustomers = $filteredCustomers->sort(
                fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name'])
            );
        } else {
            $filteredCustomers = $filteredCustomers->sort(
                fn (array $a, array $b): int => ($b['created_timestamp'] <=> $a['created_timestamp']) ?: ($b['id'] <=> $a['id'])
            );
        }

        $sortLabel = match ($sortBy) {
            'spent' => 'Belanja Terbanyak',
            'name' => 'Nama A-Z',
            default => 'Terbaru',
        };

        $nextSort = match ($sortBy) {
            'newest' => 'spent',
            'spent' => 'name',
            default => 'newest',
        };

        $viewData = [
            'customers' => $filteredCustomers->values(),
            'totalCustomersCount' => $customersCollection->count(),
            'search' => $search,
            'filter' => $filter,
            'sortBy' => $sortBy,
            'sortLabel' => $sortLabel,
            'nextSort' => $nextSort,
        ];

        if ($request->header('X-Partial-Content') === '1') {
            return view('customers.partials.list', $viewData);
        }

        return view('customers.index', $viewData);
    }

    /**
     * Tampilkan formulir penambahan pelanggan baru.
     */
    public function create(): View
    {
        return view('customers.create');
    }

    /**
     * Tampilkan formulir pembaruan data pelanggan.
     */
    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    /**
     * Simpan data pelanggan baru.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateCustomerPayload($request);

        $customer = Customer::create($validated);

        if ($request->expectsJson()) {
            $message = "Pelanggan '{$customer->name}' berhasil ditambahkan.";
            if ($request->boolean('_flash_on_redirect')) {
                $request->session()->flash('success', $message);
            }

            return response()->json([
                'message' => $message,
                'redirect_url' => route('customers.index'),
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
    public function update(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $validated = $this->validateCustomerPayload($request);

        $customer->update($validated);

        if ($request->expectsJson()) {
            $message = "Data pelanggan '{$customer->name}' berhasil diperbarui.";
            if ($request->boolean('_flash_on_redirect')) {
                $request->session()->flash('success', $message);
            }

            return response()->json([
                'message' => $message,
                'redirect_url' => route('customers.index'),
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'initials' => $customer->initials(),
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                ],
            ]);
        }

        return redirect()
            ->route('customers.index')
            ->with('success', "Data pelanggan '{$customer->name}' berhasil diperbarui.");
    }

    /**
     * Hapus data pelanggan bila belum memiliki riwayat transaksi.
     */
    public function destroy(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        if ($customer->sales()->exists()) {
            $errorMessage = "Pelanggan '{$customer->name}' tidak dapat dihapus karena sudah memiliki riwayat transaksi.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                ], 422);
            }

            return redirect()
                ->route('customers.index')
                ->with('error', $errorMessage);
        }

        $deletedId = $customer->id;
        $name = $customer->name;
        $customer->delete();

        $successMessage = "Pelanggan '{$name}' berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'deleted_id' => $deletedId,
            ]);
        }

        return redirect()
            ->route('customers.index')
            ->with('success', $successMessage);
    }

    /**
     * Validasi dan normalisasi payload input data pelanggan.
     *
     * @return array<string, mixed>
     */
    private function validateCustomerPayload(Request $request): array
    {
        $normalizedPhone = Customer::normalizePhone($request->input('phone'));
        $request->merge(['phone' => $normalizedPhone]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:13'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
