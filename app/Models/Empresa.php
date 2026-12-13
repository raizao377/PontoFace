<?php

namespace App\Models;

use App\Models\Ponto\FaceChallenge;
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
}
