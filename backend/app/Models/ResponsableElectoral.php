<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResponsableElectoral extends Model
{
    protected $table = 'responsables_electorales';

    protected $fillable = [
        'nivel',
        'municipio',
        'territorio_id',
        'comuna',
        'puesto_id',
        'mesa',
        'nombre',
        'cedula',
        'telefono',
        'correo',
        'cargo',
        'meta_votos',
        'estado',
        'notas',
        'campana_id',
    ];

    protected $casts = [
        'mesa'       => 'integer',
        'meta_votos' => 'integer',
    ];

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(PuestoVotacion::class, 'puesto_id');
    }

    public function territorio(): BelongsTo
    {
        return $this->belongsTo(Territorio::class, 'territorio_id');
    }
}

