<?php

namespace App\Models;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'customer_name',
        'order_type',
        'total_amount',
        'payment_type',
        'due_date',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'due_date' => 'date',
            'order_type' => OrderType::class,
            'payment_type' => PaymentType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function notaCode(): string
    {
        return '#KSR-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function displayCustomerName(): string
    {
        if ($this->customer && $this->customer->name) {
            return $this->customer->name;
        }

        $rawName = trim((string) $this->customer_name);
        if ($rawName !== '' && strcasecmp($rawName, 'Pelanggan Umum') !== 0) {
            return $rawName;
        }

        return $this->order_type === OrderType::Delivery
            ? 'Antar / Titip (Umum)'
            : 'Langsung di Toko (Umum)';
    }

    public function paidAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('amount');
        }

        return (float) $this->payments()->sum('amount');
    }

    public function remainingDebt(): float
    {
        return max(0.0, (float) $this->total_amount - $this->paidAmount());
    }

    public function isCredit(): bool
    {
        return $this->payment_type === PaymentType::Kredit;
    }

    public function isPaidOff(): bool
    {
        return ! $this->isCredit() || $this->remainingDebt() <= 0.0;
    }

    public function isOverdue(): bool
    {
        return $this->isCredit()
            && $this->remainingDebt() > 0.0
            && $this->due_date !== null
            && $this->due_date->lt(Carbon::today());
    }

    public function paymentBadgeLabel(): string
    {
        if ($this->isCredit()) {
            if ($this->isPaidOff()) {
                return 'LUNAS';
            }

            return $this->isOverdue() ? 'JATUH TEMPO' : 'KASBON';
        }

        $firstPayment = $this->relationLoaded('payments')
            ? $this->payments->first()
            : $this->payments()->first();

        if (! $firstPayment) {
            return 'TUNAI';
        }

        return match ($firstPayment->payment_method) {
            PaymentMethod::Qris => 'QRIS',
            PaymentMethod::Transfer => 'TRANSFER',
            default => 'TUNAI',
        };
    }
}
