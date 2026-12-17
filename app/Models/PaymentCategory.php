<?php

namespace App\Models;

use Database\Factories\PaymentCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'name',
    'description',
    'is_active',
    'sort_order',
])]
class PaymentCategory extends Model
{
    /** @use HasFactory<PaymentCategoryFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function paymentTypes(): HasMany
    {
        return $this->hasMany(PaymentType::class);
    }
}
