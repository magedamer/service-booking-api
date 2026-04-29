<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Availability extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i:s',
        'end_time' => 'datetime:H:i:s',
    ];
    
    protected $appends = [
        'day_name', 
        'start_time_formatted', 
        'end_time_formatted',
        'time_range'
    ];
    
    // Accessor for formatted start time
    public function getStartTimeFormattedAttribute()
    {
        return Carbon::parse($this->start_time)->format('g:i A');
    }
    
    // Accessor for formatted end time
    public function getEndTimeFormattedAttribute()
    {
        return Carbon::parse($this->end_time)->format('g:i A');
    }
    
    // Accessor for day name
    public function getDayNameAttribute()
    {
        $days = [
            0 => 'Sunday',
            1 => 'Monday', 
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
        ];
        
        return $days[$this->day_of_week];
    }
    
    // Accessor for time range
    public function getTimeRangeAttribute()
    {
        return $this->start_time_formatted . ' - ' . $this->end_time_formatted;
    }

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}