<?php

namespace App\Models;

use App\Models\Geo\Terminal;
use App\Models\Ponto\FaceChallenge;
use App\Models\Ponto\FaceTemplate;
use App\Models\Ponto\TimeEntry;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * @return HasMany<FaceChallenge, $this>
     */
    public function faceChallenges(): HasMany
    {
        return $this->hasMany(FaceChallenge::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Terminal, $this>
     */
    public function terminals(): HasMany
    {
        return $this->hasMany(Terminal::class);
    }

    /**
     * @return HasMany<FaceTemplate, $this>
     */
    public function faceTemplates(): HasMany
    {
        return $this->hasMany(FaceTemplate::class);
    }
}
