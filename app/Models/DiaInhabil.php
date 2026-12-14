<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiaInhabil extends Model
{
    use HasFactory;

    public const TIPO_FESTIVO = 'festivo';
    public const TIPO_CIERRE = 'cierre';
    public const TIPO_SUSPENSION = 'suspension';
    public const TIPO_SIN_SERVICIO = 'sin_servicio';

    public const STATUS_ACTIVO = 'activo';
    public const STATUS_CANCELADO = 'cancelado';

    public const TIPOS = [
        self::TIPO_FESTIVO => 'Día Festivo',
        self::TIPO_CIERRE => 'Cierre',
        self::TIPO_SUSPENSION => 'Suspensión',
        self::TIPO_SIN_SERVICIO => 'Sin Servicio',
    ];

    protected $table = 'dias_inhabiles';

    protected $fillable = [
        'fecha_inicio',
        'fecha_fin',
        'tipo',
        'motivo',
        'estatus',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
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

    public function scopeCancelado($query)
    {
        return $query->where('estatus', self::STATUS_CANCELADO);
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

    public function isCancelado(): bool
    {
        return $this->estatus === self::STATUS_CANCELADO;
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst((string) $this->tipo);
    }

    public function getCantidadDiasAttribute(): int
    {
        if (!$this->fecha_inicio || !$this->fecha_fin) {
            return 0;
        }

        return $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    /**
     * Verifica si una fecha específica (Y-m-d) está marcada como inhábil activa.
     */
    public static function isDateDisabled(string $date): bool
    {
        return static::activo()
            ->where('fecha_inicio', '<=', $date)
            ->where('fecha_fin', '>=', $date)
            ->exists();
    }

    /**
     * Obtiene el registro inhábil activo para una fecha específica.
     */
    public static function getActiveForDate(string $date): ?self
    {
        return static::activo()
            ->where('fecha_inicio', '<=', $date)
            ->where('fecha_fin', '>=', $date)
            ->first();
    }

    /**
     * Verifica si existe traslape con otro registro activo en el rango dado.
     */
    public static function hasOverlap(string $startDate, string $endDate, ?int $ignoreId = null): bool
    {
        $query = static::activo()->inDateRange($startDate, $endDate);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    /**
     * Retorna un arreglo de fechas (Y-m-d) inhábiles activas dentro de un rango.
     *
     * @return array<int, string>
     */
    public static function getDisabledDatesInRange(string $startDate, string $endDate): array
    {
        $records = static::activo()
            ->inDateRange($startDate, $endDate)
            ->get(['fecha_inicio', 'fecha_fin']);

        if ($records->isEmpty()) {
            return [];
        }

        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->startOfDay();
        $dates = [];

        foreach ($records as $record) {
            $from = $record->fecha_inicio->copy()->startOfDay()->max($rangeStart);
            $to = $record->fecha_fin->copy()->startOfDay()->min($rangeEnd);

            foreach (CarbonPeriod::create($from, $to) as $day) {
                $dates[$day->format('Y-m-d')] = true;
            }
        }

        return array_keys($dates);
    }

    /**
     * Retorna todas las fechas (Y-m-d) inhábiles activas registradas.
     *
     * @return array<int, string>
     */
    public static function getAllActiveDisabledDates(): array
    {
        $records = static::activo()->get(['fecha_inicio', 'fecha_fin']);
        if ($records->isEmpty()) {
            return [];
        }

        $dates = [];
        foreach ($records as $record) {
            foreach (CarbonPeriod::create($record->fecha_inicio, $record->fecha_fin) as $day) {
                $dates[$day->format('Y-m-d')] = true;
            }
        }

        return array_keys($dates);
    }

    /**
     * Retorna las fechas inhábiles activas excluyendo aquellas habilitadas como días extraordinarios
     * en Eventos Especiales activos, para que estos sí se contemplen en reportes y métricas.
     *
     * @return array<int, string>
     */
    public static function getDisabledDatesForReports(): array
    {
        $disabled = static::getAllActiveDisabledDates();
        if (empty($disabled)) {
            return [];
        }

        $specialDates = EventoEspecial::getAllActiveEventDates();
        if (empty($specialDates)) {
            return $disabled;
        }

        return array_values(array_diff($disabled, $specialDates));
    }
}

