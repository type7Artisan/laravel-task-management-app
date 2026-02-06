<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'action',
        'model_type',
        'model_id',
        'description',
        'changes',
        'user_id',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    /**
     * User who performed this action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related model (polymorphic)
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Create an activity log entry
     */
    public static function log(string $action, Model $model, ?User $user = null, ?string $description = null, ?array $changes = null): self
    {
        return self::create([
            'action' => $action,
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'description' => $description,
            'changes' => $changes,
            'user_id' => $user?->id ?? auth()->id(),
        ]);
    }
}
