<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class CashierCartService
{
    /**
     * Dapatkan kunci session keranjang unik untuk pengguna kasir.
     */
    public static function sessionKey(?int $userId): string
    {
        return 'tma_kasir_cart_'.($userId ?? 0);
    }

    /**
     * Hitung total kuantitas barang di keranjang sesi saat ini (untuk badge navigasi).
     */
    public static function totalItemCount(?int $userId): int
    {
        $state = Session::get(self::sessionKey($userId));
        if (! is_array($state) || empty($state['items']) || ! is_array($state['items'])) {
            return 0;
        }

        return (int) array_sum(array_map(static fn (mixed $qty): int => max(0, (int) $qty), $state['items']));
    }

    /**
     * Ambil state default keranjang kasir.
     *
     * @return array<string, mixed>
     */
    public function defaultState(): array
    {
        return [
            'items' => [],
            'customer_type' => 'umum',
            'customer_id' => null,
            'customer_name' => '',
            'order_type' => 'direct',
            'delivery_address' => '',
            'courier_id' => null,
            'payment_mode' => 'tunai',
            'non_tunai_method' => 'qris',
            'due_date' => now()->addDays(7)->toDateString(),
        ];
    }

    /**
     * Ambil state keranjang dari session Laravel yang sudah digabungkan dengan nilai bawaan.
     *
     * @return array<string, mixed>
     */
    public function getState(?int $userId): array
    {
        $stored = Session::get(self::sessionKey($userId), []);
        if (! is_array($stored)) {
            $stored = [];
        }

        $state = array_merge($this->defaultState(), $stored);
        if (! is_array($state['items'])) {
            $state['items'] = [];
        }

        return $state;
    }

    /**
     * Simpan state keranjang ke session Laravel.
     *
     * @param  array<string, mixed>  $state
     */
    public function saveState(?int $userId, array $state): void
    {
        Session::put(self::sessionKey($userId), array_merge($this->defaultState(), $state));
    }

    /**
     * Kosongkan seluruh state keranjang kasir di session.
     */
    public function clear(?int $userId): void
    {
        Session::forget(self::sessionKey($userId));
    }

    /**
     * Terapkan pra-seleksi pelanggan atau metode pembayaran dari parameter URL.
     */
    public function applyPreselection(?int $userId, ?int $customerId, string $payment): void
    {
        if (! $customerId && $payment === '') {
            return;
        }

        $state = $this->getState($userId);

        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer) {
                $state['customer_type'] = 'registered';
                $state['customer_id'] = $customer->id;
                $state['customer_name'] = $customer->name;
                if (trim((string) $state['delivery_address']) === '' && $customer->address) {
                    $state['delivery_address'] = $customer->address;
                }
            }
        }

        if ($payment === 'kredit') {
            $state['payment_mode'] = 'kasbon';
        }

        $this->saveState($userId, $state);
    }

    /**
     * Validasi item keranjang terhadap daftar produk aktif & stok terbaru, lalu hitung ringkasan.
     *
     * @param  Collection<int, Product>  $activeProducts
     * @return array{
     *     cartItems: array<int, array<string, mixed>>,
     *     cartQtyByProduct: array<int, int>,
     *     totalItemCount: int,
     *     totalUniqueCount: int,
     *     totalCartPrice: float
     * }
     */
    public function buildSummary(?int $userId, Collection $activeProducts): array
    {
        $state = $this->getState($userId);
        $productsById = $activeProducts->keyBy('id');
        $validItems = [];
        $cartItems = [];
        $totalItemCount = 0;
        $totalCartPrice = 0.0;
        $hasChanged = false;

        foreach ($state['items'] as $rawId => $rawQty) {
            $productId = (int) $rawId;
            $qty = (int) $rawQty;
            /** @var Product|null $product */
            $product = $productsById->get($productId);

            if (! $product || $product->stock <= 0 || $qty <= 0) {
                $hasChanged = true;

                continue;
            }

            $clampedQty = min($qty, (int) $product->stock);
            if ($clampedQty !== $qty || (string) $rawId !== (string) $productId) {
                $hasChanged = true;
            }

            $price = (float) $product->current_selling_price;
            $subtotal = $clampedQty * $price;

            $validItems[$productId] = $clampedQty;
            $totalItemCount += $clampedQty;
            $totalCartPrice += $subtotal;

            $cartItems[] = [
                'id' => $product->id,
                'name' => $product->name,
                'initials' => Customer::makeInitials($product->name),
                'unit' => $product->unit ?? 'pcs',
                'stock' => (int) $product->stock,
                'price' => $price,
                'image_url' => $product->image_url,
                'qty' => $clampedQty,
                'subtotal' => $subtotal,
            ];
        }

        if ($hasChanged) {
            $state['items'] = $validItems;
            $this->saveState($userId, $state);
        }

        return [
            'cartItems' => $cartItems,
            'cartQtyByProduct' => $validItems,
            'totalItemCount' => $totalItemCount,
            'totalUniqueCount' => count($cartItems),
            'totalCartPrice' => $totalCartPrice,
        ];
    }

    /**
     * Tambahkan 1 unit produk ke keranjang sesi jika stok mencukupi.
     */
    public function addItem(?int $userId, Product $product): void
    {
        if (! $product->is_active || $product->stock <= 0) {
            return;
        }

        $state = $this->getState($userId);
        $currentQty = (int) ($state['items'][$product->id] ?? 0);

        if ($currentQty < $product->stock) {
            $state['items'][$product->id] = $currentQty + 1;
            $this->saveState($userId, $state);
        }
    }

    /**
     * Kurangi 1 unit produk dari keranjang sesi atau hapus jika tinggal 1.
     */
    public function decreaseItem(?int $userId, Product $product): void
    {
        $state = $this->getState($userId);
        $currentQty = (int) ($state['items'][$product->id] ?? 0);

        if ($currentQty > 1) {
            $state['items'][$product->id] = $currentQty - 1;
        } else {
            unset($state['items'][$product->id]);
        }

        $this->saveState($userId, $state);
    }

    /**
     * Kosongkan daftar item keranjang sambil mempertahankan preferensi checkout atau reset penuh.
     */
    public function clearItems(?int $userId): void
    {
        $state = $this->getState($userId);
        $state['items'] = [];
        $this->saveState($userId, $state);
    }

    /**
     * Perbarui preferensi pelanggan, tipe layanan, dan metode pembayaran di session.
     *
     * @param  array<string, mixed>  $preferences
     */
    public function updatePreferences(?int $userId, array $preferences): void
    {
        $state = $this->getState($userId);

        if (array_key_exists('order_type', $preferences) && $preferences['order_type'] !== null) {
            $state['order_type'] = $preferences['order_type'];
            if ($preferences['order_type'] === 'direct') {
                $state['courier_id'] = null;
                if ($state['payment_mode'] === 'cod') {
                    $state['payment_mode'] = 'tunai';
                }
            }
        }

        if (array_key_exists('delivery_address', $preferences) && ($preferences['delivery_address'] !== null || array_key_exists('order_type', $preferences))) {
            $state['delivery_address'] = trim((string) ($preferences['delivery_address'] ?? ''));
        }

        if (array_key_exists('courier_id', $preferences)) {
            $state['courier_id'] = ! empty($preferences['courier_id']) ? (int) $preferences['courier_id'] : null;
        }

        if (array_key_exists('customer_type', $preferences) && $preferences['customer_type'] !== null) {
            $state['customer_type'] = $preferences['customer_type'];
            if ($preferences['customer_type'] === 'umum') {
                $state['customer_id'] = null;
                $state['customer_name'] = trim((string) ($preferences['customer_name'] ?? ''));
            }
        } elseif (array_key_exists('customer_name', $preferences)) {
            $state['customer_name'] = trim((string) ($preferences['customer_name'] ?? ''));
        }

        if (($preferences['customer_type'] ?? $state['customer_type']) === 'registered' && ! empty($preferences['customer_id'])) {
            $customer = Customer::find((int) $preferences['customer_id']);
            if ($customer) {
                $state['customer_type'] = 'registered';
                $state['customer_id'] = $customer->id;
                $state['customer_name'] = $customer->name;
                if (trim((string) $state['delivery_address']) === '' && $customer->address) {
                    $state['delivery_address'] = $customer->address;
                }
            }
        }

        if (array_key_exists('payment_mode', $preferences) && $preferences['payment_mode'] !== null) {
            $state['payment_mode'] = $preferences['payment_mode'];
        }

        if (array_key_exists('non_tunai_method', $preferences) && $preferences['non_tunai_method'] !== null) {
            $state['non_tunai_method'] = $preferences['non_tunai_method'];
        }

        if (array_key_exists('due_date', $preferences) && ! empty($preferences['due_date'])) {
            $state['due_date'] = $preferences['due_date'];
        }

        $this->saveState($userId, $state);
    }
}
