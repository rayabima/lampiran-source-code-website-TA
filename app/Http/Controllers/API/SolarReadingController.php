<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SolarReading;
use App\Events\ParameterUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Helpers\StatusHelper; // Tambahkan ini

class SolarReadingController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'voltage1' => 'required|numeric',
            'voltage2' => 'required|numeric',
            'voltage3' => 'required|numeric',
            'current1' => 'required|numeric',
            'current2' => 'required|numeric',
            'current3' => 'required|numeric',
            'temperature' => 'required|numeric',
            'light_intensity' => 'required|numeric',
            'wind_speed' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $reading = SolarReading::create($request->all());

        // Gunakan helper untuk menentukan status
        $status = StatusHelper::getStatus($reading);

        event(new ParameterUpdated([
            'voltage1' => $reading->voltage1,
            'voltage2' => $reading->voltage2,
            'voltage3' => $reading->voltage3,
            'current1' => $reading->current1,
            'current2' => $reading->current2,
            'current3' => $reading->current3,
            'temperature' => $reading->temperature,
            'light_intensity' => $reading->light_intensity,
            'wind_speed' => $reading->wind_speed,
            'status' => $status,
            'time' => $reading->reading_time,
        ]));

        return response()->json([
            'message' => 'Data berhasil disimpan',
            'data' => $reading,
            'status' => $status
        ], 201);
    }

    public function latest()
    {
        $reading = SolarReading::latest('reading_time')->first();
        return response()->json($reading);
    }

    public function getByDateRange(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $readings = SolarReading::whereBetween('reading_time', [
            $request->start_date, 
            $request->end_date
        ])->get();

        return response()->json($readings);
    }

    public function getStatistics(Request $request)
    {
        $period = $request->input('period', 'day');

        $query = SolarReading::query();

        switch ($period) {
            case 'day':
                $query->whereDate('reading_time', today());
                break;
            case 'week':
                $query->whereBetween('reading_time', [now()->startOfWeek(), now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereMonth('reading_time', now()->month)
                      ->whereYear('reading_time', now()->year);
                break;
        }

        $stats = [
            'avg_power' => $query->avg('power_output'),
            'max_power' => $query->max('power_output'),
            'avg_efficiency' => $query->avg('efficiency'),
            'avg_temperature' => $query->avg('temperature'),
            'total_readings' => $query->count(),
        ];

        return response()->json($stats);
    }
}