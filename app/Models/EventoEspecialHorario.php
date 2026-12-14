<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventoEspecialHorario extends Model
{
    use HasFactory;

    protected $table = 'evento_especial_horarios';

    protected $fillable = [
        'evento_especial_id',
        'hora_inicio',
        'hora_fin',
        'etiqueta',
        'cupo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'cupo' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function eventoEspecial(): BelongsTo
    {
        return $this->belongsTo(EventoEspecial::class, 'evento_especial_id');
    }

    public function reservaciones(): HasMany
    {
        return $this->hasMany(Reservacion::class, 'evento_especial_horario_id');
    }

    public function getRangoTextoAttribute(): string
    {
        return "{$this->hora_inicio} a {$this->hora_fin}";
    }

    public function getEtiquetaCompletaAttribute(): string
    {
        if (!empty($this->etiqueta)) {
            return "{$this->etiqueta} ({$this->hora_inicio} - {$this->hora_fin})";
        }

        return "{$this->hora_inicio} - {$this->hora_fin}";
    }
}

