<?php

namespace App\Models;

use App\Energy\NightWindow;
use App\Enums\Fuel;
use Database\Factories\MeterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An Octopus meter: the meter point number (MPAN for electricity, MPRN for
 * gas) and the serial number are what Octopus's consumption API needs.
 */
#[Fillable(['fuel', 'point_number', 'serial_number', 'is_export', 'night_starts_at', 'night_ends_at'])]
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
     * The Economy 7 night hours the user set, or the default.
     */
    public function nightWindow(): NightWindow
    {
        return NightWindow::fromTimes($this->night_starts_at, $this->night_ends_at);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
