<?php

namespace App\Models;

use App\Enums\Fuel;
use App\Octopus\OctopusMeter;
use Database\Factories\MeterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An Octopus meter: the meter point number (MPAN for electricity, MPRN for
 * gas) and the serial number are what Octopus's consumption API needs.
 */
#[Fillable(['fuel', 'point_number', 'serial_number', 'is_export'])]
class Meter extends Model
{
    /** @use HasFactory<MeterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fuel' => Fuel::class,
            'point_number' => 'encrypted',
            'serial_number' => 'encrypted',
            'is_export' => 'boolean',
        ];
    }

    /**
     * Identifies the meter among the ones Octopus lists for the account.
     */
    public function key(): string
    {
        return OctopusMeter::keyFor($this->fuel, $this->point_number, $this->serial_number);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
