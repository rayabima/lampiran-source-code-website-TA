<?php

namespace App\Http\Controllers;

use App\Models\Threshold;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $thresholdRows = Threshold::all();
        $thresholds = [];

        foreach ($thresholdRows as $row) {
            $thresholds[$row->parameter] = [
                'min' => $row->min_day,
                'max' => $row->max_day,
            ];
        }
        return view('dashboard', compact('thresholds'));
    }
}