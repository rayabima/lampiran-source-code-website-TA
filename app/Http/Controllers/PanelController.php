<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use App\Models\SolarReading;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AllDataExport;
use Carbon\Carbon;

class PanelController extends Controller
{
    protected function getFieldNames($id)
    {
        return [
            'voltage' => "voltage{$id}",
            'current' => "current{$id}"
        ];
    }
    
    protected function getTitle($id)
    {
        return "Panel {$id}";
    }
    
    protected function getUnits()
    {
        return [
            'voltage' => 'V',
            'current' => 'A',
            'power' => 'W'
        ];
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

    // FIXED: Perbaikan fungsi getDateRangeType untuk menangani single day dengan benar
    protected function getDateRangeType($startDate, $endDate)
    {
        if (!$startDate || !$endDate) {
            return 'realtime';
        }

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        
        // FIXED: Check jika tanggal sama persis (single day)
        if ($start->isSameDay($end)) {
            return 'single_day';
        }
        
        $daysDiff = $start->diffInDays($end) + 1;

        if ($daysDiff <= 7) {
            return 'weekly';
        } elseif ($daysDiff <= 31) {
            return 'monthly';
        } elseif ($daysDiff <= 365) {
            return 'yearly';
        } else {
            return 'multi_year';
        }
    }

    // ENHANCED: Enhanced function untuk mendapatkan data expandable per jam (single day)
    protected function getExpandableHourlyData($query, $id, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];
        
        // Ambil data mentah yang dikelompokkan per jam
        $rawData = $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->where($voltageField, '>', 0)
            ->where($currentField, '>', 0)
            ->select('reading_time', 'created_at', $voltageField, $currentField)
            ->orderBy('reading_time', 'asc')
            ->get();
            
        // Kelompokkan data per jam
        $groupedData = $rawData->groupBy(function($item) {
            return Carbon::parse($item->reading_time)->format('H:00');
        });
        
        // Buat struktur data expandable
        $expandableData = [];
        
        for ($hour = 6; $hour <= 18; $hour++) {
            $timeKey = sprintf('%02d:00', $hour);
            $hourData = $groupedData->get($timeKey, collect());
            
            if ($hourData->isEmpty()) {
                $expandableData[] = [
                    'hour' => $timeKey,
                    'created_at' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                    'reading_time' => Carbon::parse($startDate)->setHour($hour)->toISOString(),
                    $voltageField => 0,
                    $currentField => 0,
                    'power' => 0,
                    'min_voltage' => 0,
                    'max_voltage' => 0,
                    'min_current' => 0,
                    'max_current' => 0,
                    'data_count' => 0,
                    'is_expandable' => true,
                    'detail_data' => []
                ];
                continue;
            }

            // Hitung statistik untuk row utama
            $avgVoltage = $hourData->avg($voltageField);
            $avgCurrent = $hourData->avg($currentField);
            $minVoltage = $hourData->min($voltageField);
            $maxVoltage = $hourData->max($voltageField);
            $minCurrent = $hourData->min($currentField);
            $maxCurrent = $hourData->max($currentField);
            $count = $hourData->count();
            
            $avgVoltage = $avgVoltage ? round($avgVoltage, 2) : 0;
            $avgCurrent = $avgCurrent ? round($avgCurrent, 2) : 0;
            
            $expandableData[] = [
                'hour' => $timeKey,
                'created_at' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                'reading_time' => Carbon::parse($startDate)->setHour($hour)->toISOString(),
                $voltageField => $avgVoltage,
                $currentField => $avgCurrent,
                'power' => $avgVoltage * $avgCurrent,
                'min_voltage' => $minVoltage ? round($minVoltage, 2) : 0,
                'max_voltage' => $maxVoltage ? round($maxVoltage, 2) : 0,
                'min_current' => $minCurrent ? round($minCurrent, 2) : 0,
                'max_current' => $maxCurrent ? round($maxCurrent, 2) : 0,
                'data_count' => $count,
                'is_expandable' => true,
                'hour_label' => $timeKey,
                'detail_data' => $hourData->map(function($item) use ($voltageField, $currentField) {
                    $voltage = (float) ($item->$voltageField ?? 0);
                    $current = (float) ($item->$currentField ?? 0);
                    return [
                        'reading_time' => $item->reading_time,
                        'created_at' => $item->created_at,
                        $voltageField => $voltage,
                        $currentField => $current,
                        'power' => $voltage * $current
                    ];
                })->toArray()
            ];
        }
        
        return collect($expandableData);
    }

    // ENHANCED: Fungsi untuk mendapatkan rata-rata per jam untuk chart (single day)
    protected function getHourlyAveragesForChart($query, $id, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];
        
        $hourlyData = $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->where($voltageField, '>', 0)
            ->where($currentField, '>', 0)
            ->selectRaw('
                HOUR(reading_time) as hour,
                AVG(' . $voltageField . ') as avg_voltage,
                AVG(' . $currentField . ') as avg_current,
                COUNT(*) as data_count
            ')
            ->groupBy(DB::raw('HOUR(reading_time)'))
            ->orderBy('hour')
            ->get();

        // Fill missing hours with zero values
        $result = [];
        for ($hour = 6; $hour <= 18; $hour++) {
            $found = $hourlyData->firstWhere('hour', $hour);
            
            if ($found) {
                $voltage = round($found->avg_voltage, 2);
                $current = round($found->avg_current, 2);
                $result[] = [
                    'created_at' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                    'reading_time' => Carbon::parse($startDate)->setHour($hour)->toISOString(),
                    $voltageField => $voltage,
                    $currentField => $current,
                    'power' => $voltage * $current,
                    'data_count' => $found->data_count,
                    'hour_label' => sprintf('%02d:00', $hour)
                ];
            } else {
                $result[] = [
                    'created_at' => Carbon::parse($startDate)->setHour($hour)->toDateTimeString(),
                    'reading_time' => Carbon::parse($startDate)->setHour($hour)->toISOString(),
                    $voltageField => 0,
                    $currentField => 0,
                    'power' => 0,
                    'data_count' => 0,
                    'hour_label' => sprintf('%02d:00', $hour)
                ];
            }
        }
        
        return collect($result);
    }

    // ENHANCED: Functions untuk mendapatkan rata-rata harian, mingguan, dan bulanan
    protected function getDailyAverages($query, $id, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->where($voltageField, '>', 0)
            ->where($currentField, '>', 0)
            ->selectRaw('
                DATE(reading_time) as date,
                AVG(' . $voltageField . ') as avg_voltage,
                AVG(' . $currentField . ') as avg_current,
                MIN(' . $voltageField . ') as min_voltage,
                MAX(' . $voltageField . ') as max_voltage,
                MIN(' . $currentField . ') as min_current,
                MAX(' . $currentField . ') as max_current,
                COUNT(*) as data_count
            ')
            ->groupBy(DB::raw('DATE(reading_time)'))
            ->orderBy('date')
            ->get()
            ->map(function ($row) use ($voltageField, $currentField) {
                $voltage = round($row->avg_voltage, 2);
                $current = round($row->avg_current, 2);
                return [
                    'created_at' => Carbon::parse($row->date)->setHour(12)->toDateTimeString(),
                    'reading_time' => Carbon::parse($row->date)->setHour(12)->toISOString(),
                    $voltageField => $voltage,
                    $currentField => $current,
                    'power' => $voltage * $current,
                    'min_voltage' => round($row->min_voltage, 2),
                    'max_voltage' => round($row->max_voltage, 2),
                    'min_current' => round($row->min_current, 2),
                    'max_current' => round($row->max_current, 2),
                    'data_count' => $row->data_count,
                    'date_label' => Carbon::parse($row->date)->format('d M Y'),
                    'is_daily_average' => true
                ];
            });
    }

    protected function getWeeklyAverages($query, $id, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->where($voltageField, '>', 0)
            ->where($currentField, '>', 0)
            ->selectRaw('
                YEAR(reading_time) as year,
                WEEK(reading_time) as week,
                AVG(' . $voltageField . ') as avg_voltage,
                AVG(' . $currentField . ') as avg_current,
                MIN(' . $voltageField . ') as min_voltage,
                MAX(' . $voltageField . ') as max_voltage,
                MIN(' . $currentField . ') as min_current,
                MAX(' . $currentField . ') as max_current,
                COUNT(*) as data_count,
                MIN(DATE(reading_time)) as start_date,
                MAX(DATE(reading_time)) as end_date
            ')
            ->groupBy(DB::raw('YEAR(reading_time)'), DB::raw('WEEK(reading_time)'))
            ->orderBy('year')
            ->orderBy('week')
            ->get()
            ->map(function ($row) use ($voltageField, $currentField) {
                $voltage = round($row->avg_voltage, 2);
                $current = round($row->avg_current, 2);
                $startDate = Carbon::parse($row->start_date);
                $endDate = Carbon::parse($row->end_date);
                
                return [
                    'created_at' => $startDate->toDateTimeString(),
                    'reading_time' => $startDate->toISOString(),
                    $voltageField => $voltage,
                    $currentField => $current,
                    'power' => $voltage * $current,
                    'min_voltage' => round($row->min_voltage, 2),
                    'max_voltage' => round($row->max_voltage, 2),
                    'min_current' => round($row->min_current, 2),
                    'max_current' => round($row->max_current, 2),
                    'data_count' => $row->data_count,
                    'date_label' => 'Minggu ' . $startDate->format('d M') . ' - ' . $endDate->format('d M Y'),
                    'is_weekly_average' => true,
                    'period' => $startDate->format('d/m') . ' - ' . $endDate->format('d/m/Y')
                ];
            });
    }

    protected function getMonthlyAverages($query, $id, $startDate, $endDate)
    {
        $startDateTime = Carbon::parse($startDate)->startOfDay();
        $endDateTime = Carbon::parse($endDate)->endOfDay();
        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];
        
        return $query->whereBetween('reading_time', [$startDateTime, $endDateTime])
            ->whereTime('reading_time', '>=', '06:00:00')
            ->whereTime('reading_time', '<=', '18:00:00')
            ->where($voltageField, '>', 0)
            ->where($currentField, '>', 0)
            ->selectRaw('
                YEAR(reading_time) as year,
                MONTH(reading_time) as month,
                AVG(' . $voltageField . ') as avg_voltage,
                AVG(' . $currentField . ') as avg_current,
                MIN(' . $voltageField . ') as min_voltage,
                MAX(' . $voltageField . ') as max_voltage,
                MIN(' . $currentField . ') as min_current,
                MAX(' . $currentField . ') as max_current,
                COUNT(*) as data_count
            ')
            ->groupBy(DB::raw('YEAR(reading_time)'), DB::raw('MONTH(reading_time)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function ($row) use ($voltageField, $currentField) {
                $voltage = round($row->avg_voltage, 2);
                $current = round($row->avg_current, 2);
                $date = Carbon::create($row->year, $row->month, 1);
                
                return [
                    'created_at' => $date->toDateTimeString(),
                    'reading_time' => $date->toISOString(),
                    $voltageField => $voltage,
                    $currentField => $current,
                    'power' => $voltage * $current,
                    'min_voltage' => round($row->min_voltage, 2),
                    'max_voltage' => round($row->max_voltage, 2),
                    'min_current' => round($row->min_current, 2),
                    'max_current' => round($row->max_current, 2),
                    'data_count' => $row->data_count,
                    'date_label' => $date->format('M Y'),
                    'is_monthly_average' => true,
                    'period' => $date->format('F Y')
                ];
            });
    }

    // FIXED: Fungsi utama untuk mendapatkan data berdasarkan rentang tanggal dengan perbaikan single day detection
    protected function getDataByDateRange($query, $id, $startDate, $endDate)
    {
        $rangeType = $this->getDateRangeType($startDate, $endDate);
        
        switch ($rangeType) {
            case 'single_day':
                // FIXED: Pastikan menggunakan hourly data untuk single day
                return $this->getExpandableHourlyData(clone $query, $id, $startDate, $endDate);
            
            case 'weekly':
                return $this->getDailyAverages(clone $query, $id, $startDate, $endDate);
                
            case 'monthly':
                return $this->getWeeklyAverages(clone $query, $id, $startDate, $endDate);
                
            case 'yearly':
            case 'multi_year':
                return $this->getMonthlyAverages(clone $query, $id, $startDate, $endDate);
                
            default:
                return collect();
        }
    }

    // FIXED: Fungsi untuk mendapatkan data chart (optimized untuk chart display)
    protected function getChartDataByDateRange($query, $id, $startDate, $endDate)
    {
        $rangeType = $this->getDateRangeType($startDate, $endDate);
        
        switch ($rangeType) {
            case 'single_day':
                // FIXED: Pastikan menggunakan hourly chart data untuk single day
                return $this->getHourlyAveragesForChart(clone $query, $id, $startDate, $endDate);
                
            case 'weekly':
                return $this->getDailyAverages(clone $query, $id, $startDate, $endDate);
                
            case 'monthly':
                return $this->getWeeklyAverages(clone $query, $id, $startDate, $endDate);
                
            case 'yearly':
            case 'multi_year':
                return $this->getMonthlyAverages(clone $query, $id, $startDate, $endDate);
                
            default:
                return collect();
        }
    }

    // Enhanced getLatestReading dengan support untuk filter mode dan realtime
    public function getLatestReading($id, Request $request = null)
    {
        if (!in_array($id, [1, 2, 3])) {
            return response()->json(['error' => 'Invalid panel ID'], 400);
        }

        $fields = $this->getFieldNames($id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];

        // Check jika ada filter parameter
        $startDate = $request ? $request->input('start_date') : null;
        $endDate = $request ? $request->input('end_date') : null;
        $isFilterMode = !empty($startDate) && !empty($endDate);

        if ($isFilterMode) {
            // Mode Filter: Return average dari periode yang dipilih
            $rangeType = $this->getDateRangeType($startDate, $endDate);
            
            try {
                $startDateTime = Carbon::parse($startDate)->startOfDay();
                $endDateTime = Carbon::parse($endDate)->endOfDay();
                
                $averageData = SolarReading::whereBetween('reading_time', [$startDateTime, $endDateTime])
                    ->whereTime('reading_time', '>=', '06:00:00')
                    ->whereTime('reading_time', '<=', '18:00:00')
                    ->where($voltageField, '>', 0)
                    ->where($currentField, '>', 0)
                    ->selectRaw("
                        AVG({$voltageField}) as avg_voltage,
                        AVG({$currentField}) as avg_current,
                        COUNT(*) as data_count
                    ")
                    ->first();

                if ($averageData && $averageData->data_count > 0) {
                    $voltage = round($averageData->avg_voltage, 2);
                    $current = round($averageData->avg_current, 2);
                    $power = $voltage * $current;

                    return response()->json([
                        'reading_time' => $endDateTime->toISOString(),
                        'voltage' => $voltage,
                        'current' => $current,
                        'power' => $power,
                        'is_filter_mode' => true,
                        'period' => $this->getFilterModeLabel($rangeType, $startDate, $endDate),
                        'data_count' => $averageData->data_count,
                        'range_type' => $rangeType
                    ]);
                } else {
                    return response()->json([
                        'reading_time' => $endDateTime->toISOString(),
                        'voltage' => 0,
                        'current' => 0,
                        'power' => 0,
                        'is_filter_mode' => true,
                        'period' => 'No data available',
                        'data_count' => 0,
                        'range_type' => $rangeType
                    ]);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'reading_time' => now()->toISOString(),
                    'voltage' => 0,
                    'current' => 0,
                    'power' => 0,
                    'is_filter_mode' => true,
                    'error' => 'Invalid date range',
                    'message' => config('app.debug') ? $e->getMessage() : 'Date parsing error'
                ], 400);
            }
        } else {
            // Mode Realtime: Return data terbaru seperti biasa
            $latest = SolarReading::select('reading_time', $voltageField, $currentField)
                ->where($voltageField, '>', 0)
                ->where($currentField, '>', 0)
                ->latest('reading_time')
                ->first();

            if (!$latest) {
                $latest = SolarReading::select('reading_time', $voltageField, $currentField)
                    ->latest('reading_time')
                    ->first();
            }

            if (!$latest) {
                return response()->json([
                    'reading_time' => now()->toISOString(),
                    'voltage' => 0,
                    'current' => 0,
                    'power' => 0,
                    'is_filter_mode' => false,
                    'message' => 'No data available'
                ]);
            }

            $voltage = (float) ($latest->$voltageField ?? 0);
            $current = (float) ($latest->$currentField ?? 0);

            return response()->json([
                'reading_time' => $latest->reading_time->toISOString(),
                'voltage' => $voltage,
                'current' => $current,
                'power' => $voltage * $current,
                'is_filter_mode' => false
            ]);
        }
    }

    // Enhanced hourlyDetails dengan error handling yang lebih baik
    public function hourlyDetails($id, Request $request)
    {
        if (!in_array($id, [1, 2, 3])) {
            return response()->json(['error' => 'Invalid panel ID'], 400);
        }

        try {
            $hour = $request->input('hour');
            $date = $request->input('date', now()->format('Y-m-d'));
            
            if (!$hour || !$date) {
                return response()->json(['error' => 'Hour and date are required'], 400);
            }

            $fields = $this->getFieldNames($id);
            $voltageField = $fields['voltage'];
            $currentField = $fields['current'];
            
            $startTime = Carbon::parse($date)->setHour($hour)->setMinute(0)->setSecond(0);
            $endTime = Carbon::parse($date)->setHour($hour)->setMinute(59)->setSecond(59);
            
            $data = SolarReading::whereBetween('reading_time', [$startTime, $endTime])
                ->where($voltageField, '>', 0)
                ->where($currentField, '>', 0)
                ->select('reading_time', 'created_at', $voltageField, $currentField)
                ->orderBy('reading_time', 'asc')
                ->get()
                ->map(function ($row) use ($voltageField, $currentField) {
                    $voltage = (float) ($row->$voltageField ?? 0);
                    $current = (float) ($row->$currentField ?? 0);
                    return [
                        'reading_time' => $row->reading_time->format('H:i:s'),
                        'full_time' => $row->reading_time->format('d/m/Y H:i:s'),
                        'voltage' => round($voltage, 2),
                        'current' => round($current, 2),
                        'power' => round($voltage * $current, 2),
                        $voltageField => round($voltage, 2),
                        $currentField => round($current, 2)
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

    // ENHANCED: show method dengan perbaikan filter handling
    public function show($id, Request $request)
    {
        if (!in_array($id, [1, 2, 3])) {
            abort(404);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Enhanced validasi tanggal
        if ($startDate && $endDate) {
            try {
                $startDateTime = Carbon::parse($startDate)->startOfDay();
                $endDateTime = Carbon::parse($endDate)->endOfDay();
                
                if ($startDateTime->gt($endDateTime)) {
                    return back()->withErrors(['date_range' => 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.']);
                }
                
                if ($startDateTime->diffInDays($endDateTime) > 365) {
                    return back()->withErrors(['date_range' => 'Rentang tanggal maksimal adalah 1 tahun.']);
                }
                
            } catch (\Exception $e) {
                return back()->withErrors(['date_format' => 'Format tanggal tidak valid.']);
            }
        }

        $query = SolarReading::query();
        $data = collect();
        $tableData = collect();
        $rangeType = $this->getDateRangeType($startDate, $endDate);

        try {
            if ($startDate && $endDate) {
                // Mode Filter
                $tableData = $this->getDataByDateRange(clone $query, $id, $startDate, $endDate);
                $data = $this->getChartDataByDateRange(clone $query, $id, $startDate, $endDate);
            } else {
                // Mode Realtime - data hari ini
                $today = Carbon::today();
                $tableData = $this->getExpandableHourlyData(clone $query, $id, $today->toDateString(), $today->toDateString());
                $data = $this->getHourlyAveragesForChart(clone $query, $id, $today->toDateString(), $today->toDateString());
            }

        } catch (\Exception $e) {
            if (config('app.debug')) {
                return back()->withErrors(['query_error' => 'Query Error: ' . $e->getMessage()]);
            }
            return back()->withErrors(['date_format' => 'Terjadi kesalahan saat memproses data.']);
        }

        $fields = $this->getFieldNames($id);
        $units = $this->getUnits();
        $filterModeLabel = $this->getFilterModeLabel($rangeType, $startDate, $endDate);
        
        return view('panels.show', [
            'panelId' => $id,
            'data' => $data->toArray(),
            'readings' => $tableData,
            'tableData' => $tableData, 
            'voltageField' => $fields['voltage'],
            'currentField' => $fields['current'],
            'title' => $this->getTitle($id),
            'type' => 'panel',
            'units' => $units,
            'voltageUnit' => $units['voltage'],
            'currentUnit' => $units['current'],
            'powerUnit' => $units['power'],
            'unit' => $units['voltage'],
            'hasFilter' => !empty($startDate) && !empty($endDate),
            'filterStartDate' => $startDate,
            'filterEndDate' => $endDate,
            'isOneDayRange' => $rangeType === 'single_day',
            'rangeType' => $rangeType,
            'filterModeLabel' => $filterModeLabel
        ]);
    }

    // FIXED: Perbaikan getFilterModeLabel untuk single day
    protected function getFilterModeLabel($rangeType, $startDate, $endDate)
    {
        if (!$startDate || !$endDate) {
            return 'Mode Realtime (Data hari ini)';
        }

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        switch ($rangeType) {
            case 'single_day':
                // FIXED: Label yang benar untuk single day
                return 'Mode Filter: ' . $start->format('d M Y') . ' (Rata-rata per jam)';
            case 'weekly':
                return 'Mode Filter: ' . $start->format('d M') . ' - ' . $end->format('d M Y') . ' (Rata-rata harian)';
            case 'monthly':
                return 'Mode Filter: ' . $start->format('d M') . ' - ' . $end->format('d M Y') . ' (Rata-rata mingguan)';
            case 'yearly':
            case 'multi_year':
                return 'Mode Filter: ' . $start->format('M Y') . ' - ' . $end->format('M Y') . ' (Rata-rata bulanan)';
            default:
                return 'Mode Filter: ' . $start->format('d M Y') . ' - ' . $end->format('d M Y');
        }
    }

    // Enhanced fetchData dengan support untuk berbagai mode
    public function fetchData(Request $request)
    {
        $id = $request->route('id') ?? $request->input('id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $mode = $request->input('mode', 'chart');
        
        if (!in_array($id, [1, 2, 3])) {
            return response()->json(['error' => 'Invalid panel ID'], 400);
        }
        
        $query = SolarReading::query();
        
        try {
            if ($mode === 'gauge') {
                // Untuk gauge, gunakan getLatestReading dengan parameter request
                return $this->getLatestReading($id, $request);
            } elseif ($mode === 'table') {
                // Untuk tabel, gunakan data dengan detail
                if ($startDate && $endDate) {
                    $data = $this->getDataByDateRange(clone $query, $id, $startDate, $endDate);
                } else {
                    $today = Carbon::today();
                    $data = $this->getExpandableHourlyData(clone $query, $id, $today->toDateString(), $today->toDateString());
                }
            } else {
                // Untuk chart - gunakan data yang sudah dioptimalkan
                if ($startDate && $endDate) {
                    $data = $this->getChartDataByDateRange(clone $query, $id, $startDate, $endDate);
                } else {
                    $today = Carbon::today();
                    $data = $this->getHourlyAveragesForChart(clone $query, $id, $today->toDateString(), $today->toDateString());
                }
            }

            return response()->json($data->toArray());
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch data',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Enhanced export dengan parameter yang lebih baik
    public function export($id, Request $request)
    {
        if (!in_array($id, [1, 2, 3])) {
            return response()->json(['error' => 'Invalid panel ID'], 400);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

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

    // Enhanced getHourlyDetails dengan parameter validation yang lebih baik
    public function getHourlyDetails(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer|in:1,2,3',
                'hour' => 'required|integer|between:0,23',
                'date' => 'required|date'
            ]);
            
            $id = (int) $request->input('id');
            $hour = (int) $request->input('hour');
            $date = $request->input('date');
            $fields = $this->getFieldNames($id);
            $voltageField = $fields['voltage'];
            $currentField = $fields['current'];
            
            $startTime = Carbon::parse($date)->setHour($hour)->setMinute(0)->setSecond(0);
            $endTime = Carbon::parse($date)->setHour($hour)->setMinute(59)->setSecond(59);
            
            $data = SolarReading::whereBetween('reading_time', [$startTime, $endTime])
                ->where($voltageField, '>', 0)
                ->where($currentField, '>', 0)
                ->select('reading_time', 'created_at', $voltageField, $currentField)
                ->orderBy('reading_time', 'asc')
                ->get()
                ->map(function ($row) use ($voltageField, $currentField) {
                    $voltage = (float) ($row->$voltageField ?? 0);
                    $current = (float) ($row->$currentField ?? 0);
                    return [
                        'reading_time' => $row->reading_time->format('H:i:s'),
                        'full_time' => $row->reading_time->format('d/m/Y H:i:s'),
                        'voltage' => round($voltage, 2),
                        'current' => round($current, 2),
                        'power' => round($voltage * $current, 2),
                        $voltageField => round($voltage, 2),
                        $currentField => round($current, 2)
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
}