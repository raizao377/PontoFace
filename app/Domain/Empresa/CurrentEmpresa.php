<?php

namespace App\Domain\Empresa;

use App\Models\Empresa;

class CurrentEmpresa
{
    private ?int $id = null;

    public function set(Empresa $empresa): void
    {
        $this->id = $empresa->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function isSet(): bool
    {
        return $this->id !== null;
    }

    public function clear(): void
    {
        $this->id = null;
    }
}
