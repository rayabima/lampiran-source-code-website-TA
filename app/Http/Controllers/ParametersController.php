<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SolarReading;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AllDataExport;
use Carbon\Carbon;

class ParametersController extends Controller
{
    protected function getUnit($type)
    {
        return match($type) {
            'temperature' => '°C',
            'light_intensity' => 'lux',
            'wind_speed' => 'm/s',
            default => ''
        };
    }
    
    protected function getTitle($type)
    {
        return ucfirst(str_replace('_', ' ', $type));
    }

    protected function isOneDayRange($startDate, $endDate)
    {
        if (!$startDate || !$endDate) {
            return false;
        }
        
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        
        return $start->isSameDay($end);
    }

    protected function getDateRangeType($startDate, $endDate)
    {
        if (!$startDate || !$endDate) {
            return 'realtime';
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($start->isSameDay($end)) {
            return 'single_day';
        }

        $daysDiff = $start->diffInDays($end) + 1;

        if ($daysDiff <= 7) {
            return 'weekly';
        } elseif ($daysDiff <= 30) {
            return 'monthly';
        } else {
            return 'yearly';
        }
    }


    // PERBAIKAN: Fungsi untuk data per jam - baik untuk chart maupun table single day
    protected function getHourlyData($query, $type, $startDate, $endDate = null)
    {
        // Jika endDate tidak ada, gunakan startDate sebagai endDate
        $endDate = $endDate ?: $startDate;
        
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        // Validasi kolom parameter
        if (!in_array($type, ['temperature', 'light_intensity', 'wind_speed'])) {
            throw new \InvalidArgumentException("Invalid parameter type: {$type}");
        }
        
        // Ambil semua data dalam rentang waktu
        $rawData = $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->select('reading_time', 'created_at', DB::raw($type . ' as value'))
            ->whereNotNull($type)
            ->where($type, '>', 0)
            ->orderBy('reading_time', 'asc')
            ->get();
            
        // Kelompokkan data per jam
        $groupedData = $rawData->groupBy(function($item) {
            return Carbon::parse($item->reading_time)->format('H:00');
        });
        
        // Buat struktur data untuk semua jam (06:00 - 18:00)
        $hourlyData = [];
        
        for ($hour = 6; $hour <= 18; $hour++) {
            $timeKey = sprintf('%02d:00', $hour);
            $hourData = $groupedData->get($timeKey, collect());
            
            // Hitung statistik
            $avgValue = $hourData->avg('value');
            $minValue = $hourData->min('value');
            $maxValue = $hourData->max('value');
            $count = $hourData->count();
            
            $hourlyData[] = [
                'hour' => $timeKey,
                'created_at' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                'reading_time' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                'value' => $avgValue ? round($avgValue, 2) : null,
                'min_value' => $minValue ? round($minValue, 2) : null,
                'max_value' => $maxValue ? round($maxValue, 2) : null,
                'data_count' => $count,
                'is_expandable' => $count > 0,
                'detail_data' => $count > 0 ? $hourData->map(function($item) {
                    return [
                        'reading_time' => $item->reading_time,
                        'created_at' => $item->created_at,
                        'value' => round($item->value, 2)
                    ];
                })->toArray() : []
            ];
        }
        
        return collect($hourlyData);
    }

    // PERBAIKAN: Fungsi untuk data harian (untuk weekly range)
    protected function getDailyAverages($query, $type, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->whereNotNull($type)
            ->where($type, '>', 0)
            ->selectRaw('
                DATE(reading_time) as date,
                AVG(' . $type . ') as avg_value,
                MIN(' . $type . ') as min_value,
                MAX(' . $type . ') as max_value,
                COUNT(*) as data_count
            ')
            ->groupBy(DB::raw('DATE(reading_time)'))
            ->orderBy('date')
            ->get()
            ->map(function ($row) {
                return [
                    'created_at' => Carbon::parse($row->date)->setHour(12)->toDateTimeString(),
                    'reading_time' => Carbon::parse($row->date)->setHour(12)->toDateTimeString(),
                    'value' => round($row->avg_value, 2),
                    'min_value' => round($row->min_value, 2),
                    'max_value' => round($row->max_value, 2),
                    'data_count' => $row->data_count,
                    'is_daily_average' => true,
                    'date_formatted' => Carbon::parse($row->date)->format('d/m/Y')
                ];
            });
    }

    // PERBAIKAN: Fungsi untuk data mingguan (untuk monthly range)
    protected function getWeeklyAverages($query, $type, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->whereNotNull($type)
            ->where($type, '>', 0)
            ->selectRaw('
                YEAR(reading_time) as year,
                WEEK(reading_time) as week,
                AVG(' . $type . ') as avg_value,
                MIN(' . $type . ') as min_value,
                MAX(' . $type . ') as max_value,
                COUNT(*) as data_count,
                MIN(DATE(reading_time)) as start_date,
                MAX(DATE(reading_time)) as end_date
            ')
            ->groupBy(DB::raw('YEAR(reading_time)'), DB::raw('WEEK(reading_time)'))
            ->orderBy('year')
            ->orderBy('week')
            ->get()
            ->map(function ($row) {
                return [
                    'created_at' => Carbon::parse($row->start_date)->toDateTimeString(),
                    'reading_time' => Carbon::parse($row->start_date)->toDateTimeString(),
                    'value' => round($row->avg_value, 2),
                    'min_value' => round($row->min_value, 2),
                    'max_value' => round($row->max_value, 2),
                    'data_count' => $row->data_count,
                    'is_weekly_average' => true,
                    'period' => Carbon::parse($row->start_date)->format('d/m') . ' - ' . Carbon::parse($row->end_date)->format('d/m/Y')
                ];
            });
    }

    // PERBAIKAN: Fungsi untuk data bulanan (untuk yearly range)
    protected function getMonthlyAverages($query, $type, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->whereNotNull($type)
            ->where($type, '>', 0)
            ->selectRaw('
                YEAR(reading_time) as year,
                MONTH(reading_time) as month,
                AVG(' . $type . ') as avg_value,
                MIN(' . $type . ') as min_value,
                MAX(' . $type . ') as max_value,
                COUNT(*) as data_count
            ')
            ->groupBy(DB::raw('YEAR(reading_time)'), DB::raw('MONTH(reading_time)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function ($row) {
                $date = Carbon::create($row->year, $row->month, 1);
                return [
                    'created_at' => $date->toDateTimeString(),
                    'reading_time' => $date->toDateTimeString(),
                    'value' => round($row->avg_value, 2),
                    'min_value' => round($row->min_value, 2),
                    'max_value' => round($row->max_value, 2),
                    'data_count' => $row->data_count,
                    'is_monthly_average' => true,
                    'period' => $date->format('F Y')
                ];
            });
    }

    // PERBAIKAN: Fungsi utama untuk mendapatkan data berdasarkan rentang tanggal
    protected function getDataByDateRange($query, $type, $startDate, $endDate)
    {
        $rangeType = $this->getDateRangeType($startDate, $endDate);
        
        switch ($rangeType) {
            case 'single_day':
                // PERBAIKAN: Untuk single day, gunakan data per jam
                return $this->getHourlyData(clone $query, $type, $startDate, $endDate);
            case 'weekly':
                // Untuk 2-7 hari, tampilkan rata-rata harian
                return $this->getDailyAverages(clone $query, $type, $startDate, $endDate);
            case 'monthly':
                // Untuk 8-30 hari, tampilkan rata-rata mingguan
                return $this->getWeeklyAverages(clone $query, $type, $startDate, $endDate);
            case 'yearly':
                // Untuk >30 hari, tampilkan rata-rata bulanan
                return $this->getMonthlyAverages(clone $query, $type, $startDate, $endDate);
            default:
                return collect();
        }
    }

    // API endpoint untuk mendapatkan detail data per jam
    public function getHourlyDetails(Request $request)
    {
        try {
            // Validasi input
            $request->validate([
                'type' => 'required|in:temperature,light_intensity,wind_speed',
                'hour' => 'required|integer|between:6,18',
                'date' => 'required|date'
            ]);
            
            $type = $request->input('type');
            $hour = (int) $request->input('hour');
            $date = $request->input('date');
            
            $startTime = Carbon::parse($date)->setHour($hour)->setMinute(0)->setSecond(0);
            $endTime = Carbon::parse($date)->setHour($hour)->setMinute(59)->setSecond(59);
            
            $data = SolarReading::whereBetween('reading_time', [$startTime, $endTime])
                ->select('reading_time', 'created_at', $type)
                ->whereNotNull($type)
                ->where($type, '>', 0)
                ->orderBy('reading_time', 'asc')
                ->get()
                ->map(function ($row) use ($type) {
                    return [
                        'reading_time' => $row->reading_time->format('H:i:s'),
                        'full_time' => $row->reading_time->format('d/m/Y H:i:s'),
                        'value' => round($row->{$type}, 2)
                    ];
                });
                
            return response()->json($data);
            
        } catch (\Exception $e) {       
            return response()->json([
                'error' => 'Gagal memuat data detail',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // PERBAIKAN: Show method
    public function show($type, Request $request)
    {
        // Validasi tipe parameter yang diterima
        $allowedTypes = ['temperature', 'light_intensity', 'wind_speed'];
        if (!in_array($type, $allowedTypes)) {
            abort(404);
        }

        // Filter tanggal (opsional)
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = SolarReading::query();
        $data = collect();
        $rangeType = $this->getDateRangeType($startDate, $endDate);

        try {
            if ($startDate && $endDate) {
                // Mode filter dengan rentang tanggal
                $data = $this->getDataByDateRange(clone $query, $type, $startDate, $endDate);
            } else {
                // Mode realtime - data hari ini per jam
                $today = Carbon::today();
                $data = $this->getHourlyData(clone $query, $type, $today->toDateString());
                $rangeType = 'realtime';
            }
        } catch (\Exception $e) {
            if (config('app.debug')) {
                throw $e;
            }
            
            // Fallback ke data kosong jika error
            $data = collect();
        }

        return view('parameter.show', [
            'type' => $type,
            'data' => $data,
            'title' => $this->getTitle($type),
            'unit' => $this->getUnit($type),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'rangeType' => $rangeType,
            'isOneDayRange' => $this->isOneDayRange($startDate, $endDate)
        ]);
    }
    
    // PERBAIKAN: Fetch data method
    public function fetchData(Request $request)
    {
        $type = $request->input('type');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $mode = $request->input('mode', 'chart'); // 'gauge', 'chart', atau 'table'
        
        // Validasi tipe parameter
        if (!in_array($type, ['temperature', 'light_intensity', 'wind_speed'])) {
            return response()->json(['error' => 'Invalid parameter type'], 400);
        }

        $query = SolarReading::query();
        
        try {
            if ($mode === 'gauge') {
                // Untuk gauge, selalu ambil data real-time terbaru
                $data = $query->whereNotNull($type)
                    ->where($type, '>', 0)
                    ->latest('reading_time')
                    ->take(1)
                    ->get()
                    ->map(function ($row) use ($type) {
                        return [
                            'created_at' => $row->reading_time->toDateTimeString(),
                            'reading_time' => $row->reading_time->toDateTimeString(),
                            'value' => round($row->$type, 2),
                        ];
                    });
            } else {
                // Untuk chart dan table, gunakan logika yang sama
                if ($startDate && $endDate) {
                    $data = $this->getDataByDateRange(clone $query, $type, $startDate, $endDate);
                } else {
                    // Mode realtime - data hari ini per jam
                    $today = Carbon::today();
                    $data = $this->getHourlyData(clone $query, $type, $today->toDateString());
                }
            }
            
            // Tambahkan metadata untuk frontend
            $response = [
                'data' => $data,
                'meta' => [
                    'mode' => $mode,
                    'range_type' => $this->getDateRangeType($startDate, $endDate),
                    'has_filter' => !empty($startDate) && !empty($endDate),
                    'data_count' => $data->count(),
                    'timestamp' => now()->toISOString()
                ]
            ];
            
            return response()->json($response);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal memuat data',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Export method
    public function export($type, Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Generate filename dengan tanggal jika ada filter
        $filename = "Data Simopanel";
        if ($startDate && $endDate) {
            $filename .= "_{$startDate}_to_{$endDate}";
        } else {
            $filename .= "_" . Carbon::today()->format('Y-m-d');
        }
        $filename .= ".xlsx";

        return Excel::download(
            new AllDataExport($startDate, $endDate, 'reading_time'), 
            $filename
        );
    }
}