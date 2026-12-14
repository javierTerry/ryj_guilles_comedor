<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservacion extends Model
{
    use HasFactory;

    protected $table = 'reservaciones';

    protected $fillable = [
        'empleado_id',
        'fecha',
        'hora',
        'estatus',
        'evento_especial_id',
        'evento_especial_horario_id',
    ];

    /**
     * Scope a query to only include active reservations.
     */
    public function scopeActivas($query)
    {
        return $query->where('estatus', 'activa');
    }

    /**
     * Get the employee that owns the reservation.
     */
    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function eventoEspecial()
    {
        return $this->belongsTo(EventoEspecial::class, 'evento_especial_id');
    }

    public function eventoEspecialHorario()
    {
        return $this->belongsTo(EventoEspecialHorario::class, 'evento_especial_horario_id');
    }
}
