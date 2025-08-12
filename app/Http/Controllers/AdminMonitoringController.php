<?php 

namespace App\Http\Controllers;
use App\Models\SolarReading;
use App\Models\Threshold;
use App\Services\ThresholdService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class AdminMonitoringController extends Controller
{
    public function dataError(Request $request)
    {
        $readings = SolarReading::latest()->take(100)->get();
        $errors = collect();
        $parameterList = Threshold::pluck('parameter')->toArray();

        // Mapping jika diperlukan
        $parameterMapping = [
            'lux' => 'light_intensity', // jika parameter di threshold bernama 'lux'
        ];

        foreach ($readings as $reading) {
            // Gunakan light_intensity untuk cek siang hari
            if ($reading->light_intensity < 50) continue;

            $thresholdService = new ThresholdService($reading->light_intensity);

            foreach ($parameterList as $param) {
                // Gunakan mapping jika ada
                $columnName = $parameterMapping[$param] ?? $param;
                $value = $reading->$columnName ?? null;

                if (isset($value) && $thresholdService->isOutOfRange($param, $value)) {
                    $errors->push([
                        'waktu' => $reading->created_at,
                        'parameter' => $param,
                        'nilai' => $value,
                    ]);
                }
            }
        }

        // Pagination setup
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10; // Jumlah item per halaman
        $currentItems = $errors->slice(($currentPage - 1) * $perPage, $perPage)->values();
        
        $paginatedErrors = new LengthAwarePaginator(
            $currentItems,
            $errors->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'pageName' => 'page',
            ]
        );

        // Append query parameters to pagination links
        $paginatedErrors->appends($request->query());

        return view('admin.errors.index', [
            'errors' => $paginatedErrors,
            'totalErrors' => $errors->count(),
            'totalParameters' => $errors->groupBy('parameter')->count()
        ]);
    }
}