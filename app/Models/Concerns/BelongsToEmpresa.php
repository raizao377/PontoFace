<?php

namespace App\Models\Concerns;

use App\Domain\Empresa\CurrentEmpresa;
use App\Models\Empresa;
use App\Models\Scopes\EmpresaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToEmpresa
{
    public static function bootBelongsToEmpresa(): void
    {
        static::addGlobalScope(new EmpresaScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('empresa_id') === null) {
                $empresaId = app(CurrentEmpresa::class)->id();

                if ($empresaId !== null) {
                    $model->setAttribute('empresa_id', $empresaId);
                }
            }
        });
    }

    /**
     * @return BelongsTo<Empresa, $this>
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
