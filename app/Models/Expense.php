<?php

namespace App\Models;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    /** @use HasFactory<\Database\Factories\ExpenseFactory> */
    use HasFactory;

    public const PAYMENT_METHODS = ['card', 'cash', 'transfer', 'direct debit', 'other'];

    protected $fillable = [
        'user_id', 'category_id', 'spent_on', 'vendor', 'description',
        'amount_cents', 'vat_cents', 'currency', 'payment_method',
        'receipt_path', 'receipt_name',
    ];

    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'amount_cents' => 'integer',
            'vat_cents' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grossCents(): int
    {
        return $this->amount_cents + $this->vat_cents;
    }

    public function hasReceipt(): bool
    {
        return filled($this->receipt_path);
    }

    public function amount(): string
    {
        return Money::format($this->amount_cents);
    }

    public function vat(): string
    {
        return Money::format($this->vat_cents);
    }

    public function gross(): string
    {
        return Money::format($this->grossCents());
    }

    /**
     * A half-open range over the month: >= the first and < the first of the
     * next month. Stored dates carry a time part, so a "between the 1st and
     * the 30th" comparison would quietly drop the last day of the month.
     *
     * @param  Builder<Expense>  $query
     */
    public function scopeInMonth(Builder $query, string $month): Builder
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfDay();

        return $query
            ->where('spent_on', '>=', $start->toDateString())
            ->where('spent_on', '<', $start->addMonth()->toDateString());
    }
}
