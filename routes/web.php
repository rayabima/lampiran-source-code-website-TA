<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ParametersController;
use App\Http\Controllers\OnlineUsersController;
use App\Http\Controllers\AdminMonitoringController;
use App\Http\Controllers\AdminThresholdController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\ListUsersController;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('admin/listusers')->name('admin.listusers.')->middleware('role:admin')->group(function () {
        Route::get('/', [ListUsersController::class, 'index'])->name('index');
        Route::patch('/{user}/role', [ListUsersController::class, 'updateRole'])->name('update-role');
    });    
    
    Route::get('/admin/data-error', [AdminMonitoringController::class, 'dataError'])
        ->name('admin.data-error')
        ->middleware('role:admin');

    Route::prefix('admin/threshold')->name('admin.threshold.')->middleware('role:admin')->group(function () {
        Route::get('/', [AdminThresholdController::class, 'index'])->name('index');
        Route::put('/{id}', [AdminThresholdController::class, 'update'])->name('update');
    });
});

// ENHANCED: Panel Routes dengan proper parameter handling untuk filter dan polling
Route::prefix('panel')->name('panel.')->group(function () {
    // Main panel view dengan enhanced history filter support
    Route::get('/{id}', [PanelController::class, 'show'])
        ->where('id', '[1-3]')
        ->name('show');
    
    // ENHANCED: Data fetching dengan multiple modes (chart, table, gauge)
    Route::get('/{id}/data', [PanelController::class, 'fetchData'])
        ->where('id', '[1-3]')
        ->name('data');
    
    // FIXED: Latest reading untuk gauges dengan proper request parameter support
    // Route ini mendukung baik mode realtime maupun filter mode
    Route::get('/{id}/latest', [PanelController::class, 'getLatestReading'])
        ->where('id', '[1-3]')
        ->name('latest');
    
    // ENHANCED: Hourly details untuk expandable table rows dengan validation
    Route::get('/{id}/hourly-details', [PanelController::class, 'getHourlyDetails'])
        ->where('id', '[1-3]')
        ->name('hourly-details');
    
    // ENHANCED: Export dengan better filename generation dan parameter validation
    Route::get('/{id}/export', [PanelController::class, 'export'])
        ->where('id', '[1-3]')
        ->name('export');
    
    // Legacy fetch route (maintained for backward compatibility)
    Route::get('/fetch', [PanelController::class, 'fetchData'])->name('fetch');
});

// ENHANCED: Alternative panel routing dengan consistent method names dan proper request handling
Route::prefix('panels')->group(function () {
    // ENHANCED: Fetch-data route untuk AJAX calls dengan mode support
    Route::get('/{id}/fetch-data', [PanelController::class, 'fetchData'])
        ->where('id', '[1-3]')
        ->name('panels.fetch-data');
    
    // FIXED: Latest data route untuk gauge updates dengan proper filter support
    // Ini adalah route utama yang digunakan oleh JavaScript untuk polling gauge
    Route::get('/{id}/latest', [PanelController::class, 'getLatestReading'])
        ->where('id', '[1-3]')
        ->name('panels.latest');
    
    // ENHANCED: Hourly details route dengan consistent naming dan validation
    Route::get('/{id}/hourly-details', [PanelController::class, 'getHourlyDetails'])
        ->where('id', '[1-3]')
        ->name('panels.hourly-details');
});

// PERBAIKAN: Parameters Routes dengan filter support yang lebih baik
Route::prefix('parameter')->name('parameter.')->group(function () {
    // Show parameter data dengan history filter dan mode detection
    Route::get('/{type}', [ParametersController::class, 'show'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed')
        ->name('show');
    
    // BARU: API endpoint untuk mendapatkan detail data per jam
    Route::get('/{type}/hourly-details', [ParametersController::class, 'getHourlyDetails'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed')
        ->name('hourly-details');
});

Route::prefix('parameters')->name('parameters.')->group(function () {
    // Export parameters data dengan date range support
    Route::get('/{type}/export', [ParametersController::class, 'export'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed')
        ->name('export');
    
    // PERBAIKAN: Fetch parameters data dengan mode support dan caching
    Route::get('/fetch', [ParametersController::class, 'fetchData'])
        ->name('fetch');
    
    // BARU: Fetch data untuk tipe parameter tertentu
    Route::get('/{type}/fetch', [ParametersController::class, 'fetchData'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed')
        ->name('fetch-type');
});

// ENHANCED: API Routes untuk AJAX requests dengan better rate limiting dan caching
Route::middleware(['throttle:120,1'])->prefix('api')->group(function () {
    // ENHANCED: Panel data API dengan caching headers dan mode support
    Route::get('/panel/{id}/data', [PanelController::class, 'fetchData'])
        ->where('id', '[1-3]')
        ->middleware('cache.headers:public;max_age=300;etag');
    
    // FIXED: Latest reading API dengan proper request passing dan shorter cache untuk real-time updates
    // Route ini mendukung filter parameters untuk mode history
    Route::get('/panel/{id}/latest', [PanelController::class, 'getLatestReading'])
        ->where('id', '[1-3]')
        ->middleware('cache.headers:public;max_age=15;etag'); // Shorter cache for real-time data
    
    // ENHANCED: Hourly details API dengan parameter validation
    Route::get('/panel/{id}/hourly', [PanelController::class, 'getHourlyDetails'])
        ->where('id', '[1-3]');
    
    // PERBAIKAN: Parameters data API dengan mode support dan caching
    Route::get('/parameters/{type}/data', [ParametersController::class, 'fetchData'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed')
        ->middleware('cache.headers:public;max_age=300;etag');
    
    // BARU: Parameters gauge data API (always real-time)
    Route::get('/parameters/{type}/gauge', function($type, Request $request) {
        $request->merge(['type' => $type, 'mode' => 'gauge']);
        return app(ParametersController::class)->fetchData($request);
    })->where('type', 'temperature|humidity|light_intensity|wind_speed')
      ->middleware('cache.headers:public;max_age=15;etag');
    
    // BARU: Parameters chart data API
    Route::get('/parameters/{type}/chart', function($type, Request $request) {
        $request->merge(['type' => $type, 'mode' => 'chart']);
        return app(ParametersController::class)->fetchData($request);
    })->where('type', 'temperature|humidity|light_intensity|wind_speed')
      ->middleware('cache.headers:public;max_age=300;etag');
    
    // BARU: Parameters table data API
    Route::get('/parameters/{type}/table', function($type, Request $request) {
        $request->merge(['type' => $type, 'mode' => 'table']);
        return app(ParametersController::class)->fetchData($request);
    })->where('type', 'temperature|humidity|light_intensity|wind_speed')
      ->middleware('cache.headers:public;max_age=300;etag');
    
    // BARU: Parameters hourly details API
    Route::get('/parameters/{type}/hourly-details', [ParametersController::class, 'getHourlyDetails'])
        ->where('type', 'temperature|humidity|light_intensity|wind_speed');
});

// ENHANCED: Health check dan monitoring routes
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
        'version' => config('app.version', '1.0.0'),
        'features' => [
            'real_time_polling' => true,
            'filter_mode' => true,
            'gauge_continuous_update' => true,
            'expandable_tables' => true,
            'parameter_monitoring' => true,
            'multi_range_filters' => true
        ]
    ])->header('Cache-Control', 'no-cache, no-store, must-revalidate');
})->name('health');

// ENHANCED: System status untuk monitoring dengan comprehensive health check
Route::get('/status', function () {
    try {
        // Enhanced database connectivity check
        $start = microtime(true);
        $dbStatus = \DB::connection()->getPdo() ? 'connected' : 'disconnected';
        $dbResponseTime = round((microtime(true) - $start) * 1000, 2);
        
        // Check jika solar readings table memiliki data terbaru
        $latestReading = \DB::table('solar_readings')
            ->latest('reading_time')
            ->first();
            
        $dataFreshness = null;
        $dataStatus = 'no_data';
        
        if ($latestReading) {
            $dataFreshness = now()->diffInMinutes($latestReading->reading_time);
            
            if ($dataFreshness <= 30) {
                $dataStatus = 'fresh'; // Data fresh dalam 30 menit
            } elseif ($dataFreshness <= 180) {
                $dataStatus = 'stale'; // Data agak lama (30 menit - 3 jam)
            } else {
                $dataStatus = 'old'; // Data lama (>3 jam)
            }
        }
        
        // Check panel data availability
        $panelStatus = [];
        for ($i = 1; $i <= 3; $i++) {
            $voltageField = "voltage{$i}";
            $currentField = "current{$i}";
            
            $panelData = \DB::table('solar_readings')
                ->where($voltageField, '>', 0)
                ->where($currentField, '>', 0)
                ->latest('reading_time')
                ->first();
                
            $panelStatus["panel_{$i}"] = [
                'has_data' => $panelData !== null,
                'last_reading' => $panelData ? $panelData->reading_time : null,
                'voltage' => $panelData ? round($panelData->$voltageField, 2) : 0,
                'current' => $panelData ? round($panelData->$currentField, 2) : 0,
                'power' => $panelData ? round($panelData->$voltageField * $panelData->$currentField, 2) : 0
            ];
        }
        
        // BARU: Check parameter data availability
        $parameterStatus = [];
        $parameterTypes = ['temperature', 'light_intensity', 'wind_speed'];
        
        foreach ($parameterTypes as $type) {
            $paramData = \DB::table('solar_readings')
                ->whereNotNull($type)
                ->where($type, '>', 0)
                ->latest('reading_time')
                ->first();
                
            $parameterStatus[$type] = [
                'has_data' => $paramData !== null,
                'last_reading' => $paramData ? $paramData->reading_time : null,
                'latest_value' => $paramData ? round($paramData->$type, 2) : 0,
                'data_age_minutes' => $paramData ? now()->diffInMinutes($paramData->reading_time) : null
            ];
        }
        
        // Overall system health
        $overallStatus = 'operational';
        if ($dbStatus !== 'connected') {
            $overallStatus = 'database_error';
        } elseif ($dataStatus === 'no_data') {
            $overallStatus = 'no_data';
        } elseif ($dataStatus === 'old') {
            $overallStatus = 'data_stale';
        }
        
        return response()->json([
            'status' => $overallStatus,
            'database' => [
                'status' => $dbStatus,
                'response_time_ms' => $dbResponseTime
            ],
            'data' => [
                'latest_reading' => $latestReading ? $latestReading->reading_time : null,
                'freshness_minutes' => $dataFreshness,
                'status' => $dataStatus
            ],
            'panels' => $panelStatus,
            'parameters' => $parameterStatus,
            'system' => [
                'timestamp' => now()->toISOString(),
                'uptime_seconds' => now()->diffInSeconds(new \DateTime('2024-01-01')),
                'timezone' => config('app.timezone', 'UTC')
            ],
            'features' => [
                'polling_intervals' => [
                    'gauge_realtime' => 900, // seconds (15 minutes)
                    'gauge_filter' => 900,   // seconds (15 minutes - gauge tetap realtime)
                    'chart_realtime' => 900, // seconds (15 minutes)
                    'chart_filter' => 0      // no polling when filter active
                ],
                'supported_modes' => [
                    'realtime',
                    'single_day',
                    'weekly', 
                    'monthly',
                    'yearly'
                ],
                'supported_parameters' => [
                    'temperature',
                    'light_intensity', 
                    'wind_speed'
                ],
                'filter_ranges' => [
                    'single_day' => 'Hourly averages (06:00-18:00)',
                    'weekly' => 'Daily averages',
                    'monthly' => 'Weekly averages',
                    'yearly' => 'Monthly averages'
                ]
            ]
        ])->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'error' => config('app.debug') ? $e->getMessage() : 'System error',
            'timestamp' => now()->toISOString(),
            'database' => [
                'status' => 'error',
                'response_time_ms' => null
            ]
        ], 500)->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
})->name('status');

// ENHANCED: Development dan debugging routes (hanya aktif dalam debug mode)
if (config('app.debug')) {
    Route::prefix('debug')->group(function () {
        // Test panel data generation
        Route::get('/panel/{id}/test-data', function($id, Request $request) {
            if (!in_array($id, [1, 2, 3])) {
                return response()->json(['error' => 'Invalid panel ID'], 400);
            }
            
            $controller = new PanelController();
            
            // Generate test data untuk development
            $testData = [];
            for ($hour = 6; $hour <= 18; $hour++) {
                $voltage = rand(180, 250) + (rand(0, 100) / 100);
                $current = rand(5, 15) + (rand(0, 100) / 100);
                
                $testData[] = [
                    'hour' => sprintf('%02d:00', $hour),
                    'voltage' . $id => round($voltage, 2),
                    'current' . $id => round($current, 2),
                    'power' => round($voltage * $current, 2),
                    'reading_time' => now()->setHour($hour)->toISOString()
                ];
            }
            
            return response()->json([
                'message' => 'Test data generated for Panel ' . $id,
                'data' => $testData,
                'count' => count($testData)
            ]);
        })->where('id', '[1-3]');
        
        // BARU: Test parameter data generation
        Route::get('/parameter/{type}/test-data', function($type, Request $request) {
            if (!in_array($type, ['temperature', 'light_intensity', 'wind_speed'])) {
                return response()->json(['error' => 'Invalid parameter type'], 400);
            }
            
            $testData = [];
            for ($hour = 6; $hour <= 18; $hour++) {
                $value = match($type) {
                    'temperature' => rand(20, 35) + (rand(0, 100) / 100),
                    'light_intensity' => rand(100, 800) + (rand(0, 100) / 100),
                    'wind_speed' => rand(0, 20) + (rand(0, 100) / 100),
                    default => rand(10, 50) + (rand(0, 100) / 100)
                };
                
                $testData[] = [
                    'hour' => sprintf('%02d:00', $hour),
                    'value' => round($value, 2),
                    'reading_time' => now()->setHour($hour)->toISOString(),
                    'created_at' => now()->setHour($hour)->toISOString()
                ];
            }
            
            return response()->json([
                'message' => "Test data generated for {$type}",
                'data' => $testData,
                'count' => count($testData)
            ]);
        })->where('type', 'temperature|light_intensity|wind_speed');
        
        // Test filter modes
        Route::get('/filter-test', function(Request $request) {
            $startDate = $request->input('start_date', now()->subDays(7)->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->format('Y-m-d'));
            
            $controller = new ParametersController();
            $reflection = new \ReflectionClass($controller);
            $method = $reflection->getMethod('getDateRangeType');
            $method->setAccessible(true);
            
            $rangeType = $method->invoke($controller, $startDate, $endDate);
            
            return response()->json([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'range_type' => $rangeType,
                'days_diff' => \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)) + 1
            ]);
        });
        
        // BARU: Test parameter filter functionality
        Route::get('/parameter-filter-test/{type}', function($type, Request $request) {
            if (!in_array($type, ['temperature', 'light_intensity', 'wind_speed'])) {
                return response()->json(['error' => 'Invalid parameter type'], 400);
            }
            
            $startDate = $request->input('start_date', now()->subDays(3)->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->format('Y-m-d'));
            
            $controller = new ParametersController();
            
            // Test different modes
            $request->merge([
                'type' => $type,
                'start_date' => $startDate,  
                'end_date' => $endDate
            ]);
            
            $chartResponse = $controller->fetchData($request->merge(['mode' => 'chart']));
            $tableResponse = $controller->fetchData($request->merge(['mode' => 'table']));
            $gaugeResponse = $controller->fetchData($request->merge(['mode' => 'gauge']));
            
            return response()->json([
                'parameter' => $type,
                'date_range' => [
                    'start' => $startDate,
                    'end' => $endDate
                ],
                'chart_data_count' => json_decode($chartResponse->getContent(), true)['data'] ? count(json_decode($chartResponse->getContent(), true)['data']) : 0,
                'table_data_count' => json_decode($tableResponse->getContent(), true)['data'] ? count(json_decode($tableResponse->getContent(), true)['data']) : 0,
                'gauge_data_count' => json_decode($gaugeResponse->getContent(), true)['data'] ? count(json_decode($gaugeResponse->getContent(), true)['data']) : 0,
            ]);
        })->where('type', 'temperature|light_intensity|wind_speed');
        
        // Database query performance test
        Route::get('/db-performance', function() {
            $start = microtime(true);
            
            $results = [];
            
            // Test query untuk setiap panel
            for ($i = 1; $i <= 3; $i++) {
                $queryStart = microtime(true);
                
                $data = \DB::table('solar_readings')
                    ->select("voltage{$i}", "current{$i}", 'reading_time')
                    ->where("voltage{$i}", '>', 0)
                    ->where("current{$i}", '>', 0)
                    ->whereDate('reading_time', today())
                    ->orderBy('reading_time', 'desc')
                    ->limit(100)
                    ->get();
                    
                $queryTime = round((microtime(true) - $queryStart) * 1000, 2);
                
                $results["panel_{$i}"] = [
                    'query_time_ms' => $queryTime,
                    'record_count' => $data->count(),
                    'latest_reading' => $data->first()->reading_time ?? null
                ];
            }
            
            // BARU: Test query untuk parameters
            $parameterTypes = ['temperature', 'light_intensity', 'wind_speed'];
            foreach ($parameterTypes as $type) {
                $queryStart = microtime(true);
                
                $data = \DB::table('solar_readings')
                    ->select($type, 'reading_time')
                    ->whereNotNull($type)
                    ->where($type, '>', 0)
                    ->whereDate('reading_time', today())
                    ->orderBy('reading_time', 'desc')
                    ->limit(100)
                    ->get();
                    
                $queryTime = round((microtime(true) - $queryStart) * 1000, 2);
                
                $results["parameter_{$type}"] = [
                    'query_time_ms' => $queryTime,
                    'record_count' => $data->count(),
                    'latest_reading' => $data->first()->reading_time ?? null,
                    'latest_value' => $data->first()->$type ?? null
                ];
            }
            
            $totalTime = round((microtime(true) - $start) * 1000, 2);
            
            return response()->json([
                'total_time_ms' => $totalTime,
                'results' => $results,
                'timestamp' => now()->toISOString()
            ]);
        });
    });
}

// ENHANCED: Maintenance mode routes
Route::get('/maintenance', function() {
    if (!app()->isDownForMaintenance()) {
        return redirect('/');
    }
    
    return response()->view('maintenance', [
        'title' => 'System Maintenance',
        'message' => 'Solar monitoring system sedang dalam maintenance. Silakan coba lagi nanti.',
        'estimated_time' => '15 menit'
    ], 503);
})->name('maintenance');

// ENHANCED: Fallback route untuk handling 404 dengan better error page
Route::fallback(function() {
    return response()->view('errors.404', [
        'message' => 'Halaman yang Anda cari tidak ditemukan.',
        'suggestions' => [
            'Kembali ke Dashboard' => route('dashboard'),
            'Lihat Panel 1' => route('panel.show', 1),
            'Lihat Panel 2' => route('panel.show', 2),
            'Lihat Panel 3' => route('panel.show', 3),
            'Parameter Temperature' => route('parameter.show', 'temperature'),
            'Parameter Light Intensity' => route('parameter.show', 'light_intensity'),
            'Parameter Wind Speed' => route('parameter.show', 'wind_speed')
        ]
    ], 404);
});

require __DIR__.'/auth.php';