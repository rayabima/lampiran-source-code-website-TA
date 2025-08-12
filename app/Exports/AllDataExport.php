<?php
namespace App\Exports;

use App\Models\SolarReading;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Carbon\Carbon;

class AllDataExport implements FromView
{
    protected $startDate;
    protected $endDate;
    protected $timeColumn;

    public function __construct($startDate = null, $endDate = null, $timeColumn = 'reading_time')
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->timeColumn = $timeColumn;
    }

    public function view(): View
    {
        $query = SolarReading::query();

        // Jika ada filter tanggal, gunakan filter tanggal
        if ($this->startDate && $this->endDate) {
            try {
                $startDateTime = Carbon::parse($this->startDate)->startOfDay();
                $endDateTime = Carbon::parse($this->endDate)->endOfDay();
                
                $query->whereBetween($this->timeColumn, [$startDateTime, $endDateTime]);
            } catch (\Exception $e) {
                // Jika gagal parse tanggal, fallback ke data hari ini
                $today = Carbon::today();
                $query->whereBetween($this->timeColumn, [
                    $today->startOfDay(), 
                    $today->copy()->endOfDay()
                ]);
            }
        } else {
            // Jika tidak ada filter tanggal, ambil semua data hari ini
            $today = Carbon::today();
            $query->whereBetween($this->timeColumn, [
                $today->startOfDay(), 
                $today->copy()->endOfDay()
            ]);
        }

        // Ambil semua data yang diperlukan
        $data = $query->select(
            $this->timeColumn,
            'voltage1',
            'current1', 
            'voltage2',
            'current2',
            'voltage3',
            'current3',
            'temperature',
            'light_intensity',
            'wind_speed'
        )->orderBy($this->timeColumn, 'desc')->get();

        // Tambahkan perhitungan power untuk setiap panel
        $data = $data->map(function ($item) {
            $voltage1 = (float) ($item->voltage1 ?? 0);
            $current1 = (float) ($item->current1 ?? 0);
            $voltage2 = (float) ($item->voltage2 ?? 0);
            $current2 = (float) ($item->current2 ?? 0);
            $voltage3 = (float) ($item->voltage3 ?? 0);
            $current3 = (float) ($item->current3 ?? 0);
            
            return (object) [
                'reading_time' => $item->{$this->timeColumn},
                'voltage1' => $voltage1,
                'current1' => $current1,
                'power1' => $voltage1 * $current1,
                'voltage2' => $voltage2,
                'current2' => $current2,
                'power2' => $voltage2 * $current2,
                'voltage3' => $voltage3,
                'current3' => $current3,
                'power3' => $voltage3 * $current3,
                'temperature' => $item->temperature,
                'light_intensity' => $item->light_intensity,
                'wind_speed' => $item->wind_speed
            ];
        });

        return view('exports.all_data', [
            'data' => $data,
            'timeColumn' => $this->timeColumn,
            'hasDateFilter' => !empty($this->startDate) && !empty($this->endDate),
            'startDate' => $this->startDate,
            'endDate' => $this->endDate
        ]);
    }
}