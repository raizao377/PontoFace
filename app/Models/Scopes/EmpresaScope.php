<?php

namespace App\Models\Scopes;

use App\Domain\Empresa\CurrentEmpresa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class EmpresaScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $empresaId = app(CurrentEmpresa::class)->id();

        if ($empresaId !== null) {
            $builder->where($model->getTable().'.empresa_id', $empresaId);
        }
    }
}
