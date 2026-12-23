<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan audit untuk semua perubahan penting pada aset dan komponen.
 *
 * Setiap entri mencatat siapa (user), apa (event), pada objek apa (auditable),
 * data sebelum dan sesudah perubahan, serta metadata request (IP, user agent).
 */
class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_type',
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable()
    {
        return $this->morphTo();
    }

    /**
     * Buat entri audit log.
     *
     * @param  string  $event  created, updated, deleted, restored, assigned, returned, transferred, installed, removed, moved
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $event,
        mixed $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): self {
        $userId ??= auth()->id();

        return self::create([
            'user_type' => $userId ? User::class : null,
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => $auditable instanceof Model ? get_class($auditable) : $auditable,
            'auditable_id' => $auditable instanceof Model ? $auditable->id : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }
}
