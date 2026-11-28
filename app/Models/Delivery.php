<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'delivery_address',
        'scheduled_at',
        'status',
        'started_at',
        'picked_up_at',
        'arrived_at',
        'completed_at',
        'courier_id',
        'recipient_name',
        'proof_photo',
        'delivery_notes',
        'cash_collected_amount',
        'cash_deposited_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'arrived_at' => 'datetime',
            'completed_at' => 'datetime',
            'cash_deposited_at' => 'datetime',
            'cash_collected_amount' => 'decimal:2',
            'status' => DeliveryStatus::class,
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function scopeForCourier(Builder $query, int $courierId): Builder
    {
        return $query->where('courier_id', $courierId);
    }

    public function scopeActiveQueue(Builder $query): Builder
    {
        return $query->whereIn('status', [
            DeliveryStatus::Menunggu->value,
            DeliveryStatus::Diantar->value,
        ]);
    }

    public function resiCode(): string
    {
        return '#KRM-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function proofPhotoUrl(): ?string
    {
        if (! $this->proof_photo) {
            return null;
        }

        if (str_starts_with($this->proof_photo, 'http://') || str_starts_with($this->proof_photo, 'https://')) {
            return $this->proof_photo;
        }

        return '/storage/'.ltrim($this->proof_photo, '/');
    }

    public function statusEnum(): DeliveryStatus
    {
        if ($this->status instanceof DeliveryStatus) {
            return $this->status;
        }

        return DeliveryStatus::tryFrom((string) $this->status) ?? DeliveryStatus::Menunggu;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function filterKey(): string
    {
        return $this->statusEnum()->filterKey();
    }

    public function requiresCashCollection(): bool
    {
        $sale = $this->sale;

        if (! $sale) {
            return false;
        }

        return ! $sale->isCredit() && $sale->remainingDebt() > 0.0;
    }

    public function paymentStatusLabel(): string
    {
        $sale = $this->sale;

        if (! $sale) {
            return 'Tagih Tunai';
        }

        if ($sale->isCredit()) {
            return $sale->remainingDebt() <= 0.0 ? 'Sudah Lunas' : 'Dicatat Kasbon';
        }

        return $sale->remainingDebt() <= 0.0 ? 'Sudah Lunas' : 'Tagih Tunai';
    }

    public function queuePaymentBadge(): string
    {
        $sale = $this->sale;

        if (! $sale) {
            return 'TUNAI';
        }

        if ($sale->isCredit()) {
            return $sale->remainingDebt() <= 0.0 ? 'LUNAS' : 'KASBON';
        }

        return $sale->remainingDebt() <= 0.0 ? $sale->paymentBadgeLabel() : 'TUNAI';
    }
}
