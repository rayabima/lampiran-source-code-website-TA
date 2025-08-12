<?php

namespace App\Services;

use App\Models\Threshold;

class ThresholdService
{
    protected bool $isNight;

    public function __construct(float $lux)
    {
        
        $this->isNight = $lux < 50;
    }

    public function getThreshold(string $parameter): ?array
    {
        $threshold = Threshold::where('parameter', $parameter)->first();
        if (!$threshold) return null;

        return [
            'min' => $threshold->min_day,
            'max' => $threshold->max_day,
        ];
    }

    public function isOutOfRange(string $parameter, float $value): bool
    {

        if ($this->isNight) {
            return false;
        }

        $range = $this->getThreshold($parameter);
        if (!$range) return false;

        if ($range['min'] !== null && $value < $range['min']) return true;
        if ($range['max'] !== null && $value > $range['max']) return true;

        return false;
    }
}