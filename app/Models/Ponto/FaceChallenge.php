<?php

namespace App\Models\Ponto;

use App\Models\Concerns\BelongsToEmpresa;
use App\Models\User;
use Database\Factories\Ponto\FaceChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['empresa_id', 'user_id', 'terminal_id', 'device_id', 'nonce', 'action', 'expires_at', 'used_at'])]
class FaceChallenge extends Model
{
    /** @use HasFactory<FaceChallengeFactory> */
    use BelongsToEmpresa, HasFactory;

    public const ACTION_BLINK = 'blink';

    public const ACTION_TURN_LEFT = 'turn_left';

    public const ACTION_TURN_RIGHT = 'turn_right';

    public const ACTION_SMILE = 'smile';

    /**
     * @return array<int, string>
     */
    public static function actions(): array
    {
        return [
            self::ACTION_TURN_LEFT,
            self::ACTION_TURN_RIGHT,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isUsable(): bool
    {
        return ! $this->isUsed() && ! $this->isExpired();
    }

    public function consume(): bool
    {
        $usedAt = now();

        $consumed = static::query()
            ->whereKey($this->getKey())
            ->whereNull('used_at')
            ->where('expires_at', '>', $usedAt)
            ->update(['used_at' => $usedAt]);

        if ($consumed === 1) {
            $this->used_at = $usedAt;
        }

        return $consumed === 1;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
