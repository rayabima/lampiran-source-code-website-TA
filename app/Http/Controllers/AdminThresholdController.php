<?php

// app/Http/Controllers/AdminThresholdController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Threshold;

class AdminThresholdController extends Controller
{
    public function index()
    {
        $thresholds = Threshold::all();
        return view('admin.threshold.index', compact('thresholds'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'min_day' => 'nullable|numeric',
            'max_day' => 'nullable|numeric',
        ]);

        $threshold = Threshold::findOrFail($id);
        $threshold->update($request->only(['min_day', 'max_day']));

        return back()->with('success', 'Threshold berhasil diperbarui.');
    }
}