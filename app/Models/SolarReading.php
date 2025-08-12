<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolarReading extends Model
{
    protected $fillable = [
        'voltage1',
        'voltage2',
        'voltage3',
        'current1',
        'current2',
        'current3',
        'temperature',
        'light_intensity',
        'wind_speed',
        'power_output',
        'efficiency',
        'reading_time'
    ];

    protected $casts = [
        'reading_time' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Hitung power output otomatis (P = V * I)
            $power1 = $model->voltage1 * $model->current1;
            $power2 = $model->voltage2 * $model->current2;
            $power3 = $model->voltage3 * $model->current3;
            $model->power_output = $power1 + $power2 +$power3;
            
            // Hitung efisiensi (simpel, dapat disesuaikan)
            // Asumsi: efisiensi = (power output / (light_intensity * panel_area)) * 100
            // Di sini kita asumsikan panel_area = 100 m² untuk panel 20kWh
            $theoretical_max = $model->light_intensity * 100;
            if ($theoretical_max > 0) {
                $model->efficiency = ($model->power_output / $theoretical_max) * 100;
            }
        });
    }
}