<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventoEspecial extends Model
{
    use HasFactory;

    public const STATUS_ACTIVO = 'activo';
    public const STATUS_CANCELADO = 'cancelado';

    protected $table = 'eventos_especiales';

    protected $fillable = [
        'nombre',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'fechas_especificas',
        'hora_apertura_reservas',
        'hora_cierre_reservas',
        'habilitado',
        'estatus',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fechas_especificas' => 'array',
            'habilitado' => 'boolean',
        ];
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(EventoEspecialHorario::class, 'evento_especial_id')->orderBy('orden')->orderBy('hora_inicio');
    }

    public function reservaciones(): HasMany
    {
        return $this->hasMany(Reservacion::class, 'evento_especial_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActivo($query)
    {
        return $query->where('estatus', self::STATUS_ACTIVO);
    }

    public function scopeHabilitado($query)
    {
        return $query->where('estatus', self::STATUS_ACTIVO)->where('habilitado', true);
    }

    public function scopeInDateRange($query, string $startDate, string $endDate)
    {
        return $query->where('fecha_inicio', '<=', $endDate)
                     ->where('fecha_fin', '>=', $startDate);
    }

    public function isActivo(): bool
    {
        return $this->estatus === self::STATUS_ACTIVO;
    }

    public function isHabilitadoParaReservas(): bool
    {
        return $this->isActivo() && (bool) $this->habilitado;
    }

    /**
     * Lista ordenada de fechas exactas (Y-m-d) que comprende el evento.
     *
     * @return array<int, string>
     */
    public function getFechasListaAttribute(): array
    {
        if (is_array($this->fechas_especificas) && !empty($this->fechas_especificas)) {
            $sorted = array_values(array_unique($this->fechas_especificas));
            sort($sorted);

            return $sorted;
        }

        if (!$this->fecha_inicio || !$this->fecha_fin) {
            return [];
        }

        $dates = [];
        foreach (CarbonPeriod::create($this->fecha_inicio, $this->fecha_fin) as $day) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    public function getCantidadDiasAttribute(): int
    {
        return count($this->fechas_lista);
    }

    public function coversDate(string $date): bool
    {
        return in_array($date, $this->fechas_lista, true);
    }

    /**
     * Verifica si la hora actual se encuentra dentro de la ventana temporal de apertura/cierre de reservas del evento.
     */
    public function isWithinReservationWindow(?Carbon $now = null): bool
    {
        $timezone = config('app.timezone', 'America/Mexico_City');
        $current = ($now ?? Carbon::now($timezone))->format('H:i');
        $open = $this->hora_apertura_reservas ?: '00:00';
        $close = $this->hora_cierre_reservas ?: '23:59';

        return $current >= $open && $current <= $close;
    }

    /**
     * Verifica si existe traslape de fechas exactas con otro evento especial activo.
     *
     * @param array<int, string> $targetDates
     */
    public static function hasDateOverlap(array $targetDates, ?int $ignoreId = null): bool
    {
        if (empty($targetDates)) {
            return false;
        }

        $minDate = min($targetDates);
        $maxDate = max($targetDates);

        $query = static::activo()->inDateRange($minDate, $maxDate);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        foreach ($query->get() as $existing) {
            if (!empty(array_intersect($targetDates, $existing->fechas_lista))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retorna todas las fechas extraordinarias (Y-m-d) pertenecientes a eventos especiales activos
     * para que sean contempladas en reportes, gráficas y cálculos.
     *
     * @return array<int, string>
     */
    public static function getAllActiveEventDates(): array
    {
        $records = static::activo()->get(['fecha_inicio', 'fecha_fin', 'fechas_especificas']);
        if ($records->isEmpty()) {
            return [];
        }

        $dates = [];
        foreach ($records as $record) {
            foreach ($record->fechas_lista as $d) {
                $dates[$d] = true;
            }
        }

        return array_keys($dates);
    }
}

