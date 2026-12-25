<?php

namespace App\Models\Ponto;

use App\Domain\Empresa\CurrentEmpresa;
use App\Models\Concerns\BelongsToEmpresa;
use App\Models\Geo\Terminal;
use App\Models\User;
use Database\Factories\Ponto\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['empresa_id', 'user_id', 'terminal_id', 'device_id', 'recorded_at', 'match_score'])]
class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use BelongsToEmpresa, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'match_score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Terminal, $this>
     */
    public function terminal(): BelongsTo
    {
        return $this->belongsTo(Terminal::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::creating(function (TimeEntry $entry): void {
            if ($entry->empresa_id === null) {
                $entry->empresa_id = app(CurrentEmpresa::class)->id();
            }

            if ($entry->recorded_at === null) {
                $entry->recorded_at = now();
            }

            $previous = static::withoutGlobalScopes()
                ->where('empresa_id', $entry->empresa_id)
                ->orderByDesc('id')
                ->first();

            $entry->previous_hash = $previous?->hash;
            $entry->hash = $entry->computeHash();
        });

        static::updating(function (): void {
            throw new LogicException('Time entries are insert-only.');
        });

        static::deleting(function (): void {
            throw new LogicException('Time entries are insert-only.');
        });
    }

    public function computeHash(): string
    {
        $payload = json_encode([
            'empresa_id' => $this->empresa_id,
            'user_id' => $this->user_id,
            'terminal_id' => $this->terminal_id,
            'device_id' => $this->device_id,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'match_score' => $this->match_score === null ? null : (float) $this->match_score,
            'previous_hash' => $this->previous_hash,
        ], JSON_UNESCAPED_SLASHES);

        return hash('sha256', (string) $payload);
    }
}
