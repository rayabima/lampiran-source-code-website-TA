<?php
namespace App\Exports;

use App\Models\SolarReading;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Carbon\Carbon;

class PanelExport implements FromView
{
    protected $id;
    protected $startDate;
    protected $endDate;
    protected $timeColumn;

    public function __construct($id, $startDate = null, $endDate = null, $timeColumn = 'reading_time')
    {
        $this->id = $id;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->timeColumn = $timeColumn;
    }

    protected function getFieldNames($id)
    {
        return [
            'voltage' => "voltage{$id}",
            'current' => "current{$id}"
        ];
    }

    public function view(): View
    {
        $query = SolarReading::query();
        $fields = $this->getFieldNames($this->id);
        $voltageField = $fields['voltage'];
        $currentField = $fields['current'];

        // Jika ada filter tanggal, gunakan filter tanggal
        if ($this->startDate && $this->endDate) {
            try {
                $startDateTime = Carbon::parse($this->startDate)->startOfDay();
                $endDateTime = Carbon::parse($this->endDate)->endOfDay();
                
                $query->whereBetween($this->timeColumn, [$startDateTime, $endDateTime]);
            } catch (\Exception $e) {
                // Jika gagal parse tanggal, fallback ke mode pengamatan
            }
        } else {
            // Mode pengamatan: ambil 20 data terakhir
            $query->orderBy($this->timeColumn, 'desc')->take(20);
        }

        // Ambil data hanya untuk panel yang spesifik
        $data = $query->select(
            $this->timeColumn,
            "{$voltageField} as voltage", 
            "{$currentField} as current"
        )->orderBy($this->timeColumn, 'desc')->get();

        // Tambahkan perhitungan power untuk setiap record
        $data = $data->map(function ($item) {
            $voltage = (float) ($item->voltage ?? 0);
            $current = (float) ($item->current ?? 0);
            
            return (object) [
                'reading_time' => $item->{$this->timeColumn},
                'voltage' => $voltage,
                'current' => $current,
                'power' => $voltage * $current
            ];
        });

        return view('exports.panel', [
            'data' => $data,
            'panelId' => $this->id,
            'timeColumn' => $this->timeColumn,
            'hasDateFilter' => !empty($this->startDate) && !empty($this->endDate),
            'startDate' => $this->startDate,
            'endDate' => $this->endDate
        ]);
    }
}