<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapitalExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'source_account',
        'category',
        'title',
        'amount',
        'recorded_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hasilkan kode transaksi keuangan berformat #KEU-YYYY-NNN.
     */
    public function transactionCode(): string
    {
        $year = ($this->recorded_at ?? $this->created_at ?? now())->format('Y');

        return '#KEU-'.$year.'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function isModal(): bool
    {
        return $this->type === 'modal';
    }
}
