<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ThresholdSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        \App\Models\Threshold::insert([
        ['parameter' => 'voltage1', 'min_day' => 110, 'max_day' => 240],
        ['parameter' => 'voltage2', 'min_day' => 110, 'max_day' => 240],
        ['parameter' => 'voltage3', 'min_day' => 110, 'max_day' => 240],
        ['parameter' => 'current1', 'min_day' => 2, 'max_day' => 10],
        ['parameter' => 'current2', 'min_day' => 2, 'max_day' => 10],
        ['parameter' => 'current3', 'min_day' => 2, 'max_day' => 10],
        ['parameter' => 'temperature', 'min_day' => 0, 'max_day' => 50],
        ['parameter' => 'light_intensity', 'min_day' => 1000, 'max_day' => 7000],
        ['parameter' => 'wind_speed', 'min_day' => 0, 'max_day' => 30],
    ]);
    }
}