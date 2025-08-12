<?php

namespace App\Exports;

use App\Models\SolarReading;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromView;
use Carbon\Carbon;

class ParametersExport implements FromView
{
    protected $type;
    protected $startDate;
    protected $endDate;
    protected $timeColumn;

    public function __construct($type, $startDate = null, $endDate = null, $timeColumn = 'reading_time')
    {
        $this->type = $type;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->timeColumn = $timeColumn;
    }
    
    protected function getTitle($type)
    {
        return ucfirst(str_replace('_', ' ', $type));
    }

    protected function getUnit($type)
    {
        return match($type) {
            'temperature' => '°C',
            'light_intensity' => 'lux',
            'wind_speed' => 'm/s',
            default => ''
        };
    }

    public function view(): View
    {
        $query = SolarReading::query();

        // Validasi tipe parameter yang valid
        $allowedTypes = ['temperature', 'light_intensity', 'wind_speed'];
        if (!in_array($this->type, $allowedTypes)) {
            // Jika tipe tidak valid, return empty data
            return view('exports.parameter', [
                'data' => collect(),
                'type' => $this->type,
                'title' => $this->getTitle($this->type),
                'unit' => $this->getUnit($this->type),
                'timeColumn' => $this->timeColumn,
                'hasDateFilter' => false,
                'startDate' => null,
                'endDate' => null
            ]);
        }

        // Jika ada filter tanggal, gunakan filter tanggal
        if ($this->startDate && $this->endDate) {
            try {
                $startDateTime = Carbon::parse($this->startDate)->startOfDay();
                $endDateTime = Carbon::parse($this->endDate)->endOfDay();
                
                $query->whereBetween($this->timeColumn, [$startDateTime, $endDateTime]);
            } catch (\Exception $e) {
                // Jika gagal parse tanggal, fallback ke mode pengamatan
                $query->orderBy($this->timeColumn, 'desc')->take(20);
            }
        } else {
            // Mode pengamatan: ambil 20 data terakhir
            $query->orderBy($this->timeColumn, 'desc')->take(20);
        }

        // Ambil data hanya untuk parameter yang spesifik
        $data = $query->select(
            $this->timeColumn,
            DB::raw("{$this->type} as value")
        )->orderBy($this->timeColumn, 'desc')->get();

        return view('exports.parameter', [
            'data' => $data,
            'type' => $this->type,
            'title' => $this->getTitle($this->type),
            'unit' => $this->getUnit($this->type),
            'timeColumn' => $this->timeColumn,
            'hasDateFilter' => !empty($this->startDate) && !empty($this->endDate),
            'startDate' => $this->startDate,
            'endDate' => $this->endDate
        ]);
    }
}