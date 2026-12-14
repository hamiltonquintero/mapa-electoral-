<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PuestoVotacionSimpleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo_registraduria ?? $this->codigo,
            'codigo_registraduria' => $this->codigo_registraduria,
            'comuna' => $this->comuna,
            'direccion' => $this->direccion,
            'total_mesas' => $this->total_mesas,
            'mujeres' => $this->mujeres,
            'hombres' => $this->hombres,
            'censo_total' => $this->censo_total,
            'latitud' => $this->latitud,
            'longitud' => $this->longitud,
        ];
    }
}
