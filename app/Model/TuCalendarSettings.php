<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class TuCalendarSettings extends Model
{
    protected $table = 'tu_calendar_settings';

    protected $fillable = [
        'section',
        'recertification_type',
        'month',
        'year',
        'status',
    ];

    public const TYPES = ['Attributes', 'Variable'];

    public const MONTHS = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
}
