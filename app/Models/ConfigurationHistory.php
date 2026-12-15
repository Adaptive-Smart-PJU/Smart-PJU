<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConfigurationChangeAction;
use Database\Factories\ConfigurationHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'lamp_id',
    'operation_parameter_id',
    'changed_by',
    'lamp_code',
    'profile_name',
    'action',
    'changed_fields',
    'previous_values',
    'new_values',
    'recorded_at',
])]
class ConfigurationHistory extends Model
{
    /** @use HasFactory<ConfigurationHistoryFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'action' => 'UPDATED',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ConfigurationChangeAction::class,
            'changed_fields' => 'array',
            'previous_values' => 'array',
            'new_values' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lamp, $this>
     */
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    /**
     * @return BelongsTo<OperationParameter, $this>
     */
    public function operationParameter(): BelongsTo
    {
        return $this->belongsTo(OperationParameter::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    #[Scope]
    protected function chronological(Builder $query): Builder
    {
        return $query->orderBy('recorded_at')->orderBy('id');
    }
}
