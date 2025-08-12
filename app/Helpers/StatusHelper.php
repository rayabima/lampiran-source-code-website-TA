<?php

namespace App\Helpers;

use App\Models\SolarReading;

class StatusHelper
{
    public static function getStatus(SolarReading $reading): string
    {
        if (
            $reading->voltage1 > 250 || $reading->voltage2 > 250 || $reading->voltage3 > 250 ||
            $reading->current1 > 20 || $reading->current2 > 20 || $reading->current3 > 20 ||
            $reading->temperature > 50 ||
            $reading->wind_speed > 40 ||
            $reading->light_intensity > 1200
        ) {
            return 'bahaya';
        }

        if (
            $reading->voltage1 > 230 || $reading->voltage2 > 230 || $reading->voltage3 > 230 ||
            $reading->current1 > 15 || $reading->current2 > 15 || $reading->current3 > 15 ||
            $reading->temperature > 40 ||
            $reading->wind_speed > 25 ||
            $reading->light_intensity > 1000
        ) {
            return 'waspada';
        }

        return 'baik';
    }
}