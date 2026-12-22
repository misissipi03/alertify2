<?php

namespace App\Models;

use App\Support\Disasters;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Report extends Model
{
    use HasFactory;

    public const DISASTER_TYPES = ['flood', 'earthquake', 'fire', 'hurricane', 'landslide'];

    /** Ordered from least to most severe. */
    public const SEVERITIES = ['low', 'medium', 'high', 'critical'];

    private const EARTH_RADIUS_KM = 6371;

    protected $fillable = [
        'location',
        'state',
        'description',
        'latitude',
        'longitude',
        'disaster_type',
        'date',
        'time',
        'severity',
        'user_id',
        'image',
    ];

    /** Reports are public, but who filed them is not. */
    protected $hidden = ['user_id'];

    protected static function booted(): void
    {
        static::deleted(function (Report $report) {
            if ($report->image) {
                Storage::disk('public')->delete($report->image);
            }
        });
    }

    public function typeLabel(): string
    {
        return Disasters::type($this->disaster_type)['label'];
    }

    /** When it happened. Reporters enter Malaysian local time. */
    public function occurredAt(): Carbon
    {
        return Carbon::parse("{$this->date} {$this->time}", 'Asia/Kuala_Lumpur');
    }

    /** Sort by how serious a report is, rather than alphabetically. */
    public function scopeOrderBySeverity(Builder $query, string $direction = 'desc'): void
    {
        $query->orderByRaw(
            "CASE severity WHEN 'critical' THEN 3 WHEN 'high' THEN 2 WHEN 'medium' THEN 1 ELSE 0 END "
            .($direction === 'asc' ? 'asc' : 'desc')
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'user_id');
    }

    /**
     * Reports created since $since within $radiusKm of a point, nearest first.
     * Each report gets a "distance" attribute in kilometres.
     *
     * The database narrows by latitude and the exact distance is computed here,
     * because SQLite builds often lack the trigonometric functions.
     */
    public static function nearby(float $latitude, float $longitude, float $radiusKm, DateTimeInterface $since): Collection
    {
        $latitudeDelta = rad2deg($radiusKm / self::EARTH_RADIUS_KM);

        return static::query()
            ->where('created_at', '>=', $since)
            ->whereBetween('latitude', [$latitude - $latitudeDelta, $latitude + $latitudeDelta])
            ->get()
            ->each(fn (Report $report) => $report->setAttribute('distance', $report->distanceTo($latitude, $longitude)))
            ->filter(fn (Report $report) => $report->distance <= $radiusKm)
            ->sortBy('distance')
            ->values();
    }

    /** Great-circle (haversine) distance in kilometres. */
    public function distanceTo(float $latitude, float $longitude): float
    {
        $dLat = deg2rad($this->latitude - $latitude);
        $dLng = deg2rad($this->longitude - $longitude);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad((float) $this->latitude)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * asin(min(1, sqrt($a)));
    }
}
