<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\LabDocument;
use App\Models\LabLogbook;
use App\Models\Laboratory;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PublicDashboardController extends Controller
{
    public function index(Request $request)
    {
        $laboratory = Laboratory::where('is_active', true)->first();

        $schedules = Booking::with(['user', 'laboratory'])
            ->where('end_time', '>=', Carbon::now())
            ->whereIn('status', ['approved', 'approved_dosen', 'approved_laboran', 'completed'])
            ->orderBy('start_time', 'asc')
            ->get();

        $todayLogbooks = LabLogbook::whereDate('entry_at', Carbon::today())
            ->orderByDesc('entry_at')
            ->get();

        $documents = LabDocument::where('is_active', true)->latest()->get();

        $initialTab = $request->query('tab', 'peminjaman');

        return view('welcome', compact('laboratory', 'schedules', 'todayLogbooks', 'documents', 'initialTab'));
    }

    public function jadwal()
    {
        $laboratory = Laboratory::where('is_active', true)->first();

        $schedules = Booking::with(['user', 'laboratory'])
            ->where('end_time', '>=', Carbon::now())
            ->whereIn('status', ['approved', 'approved_dosen', 'approved_laboran', 'completed'])
            ->orderBy('start_time', 'asc')
            ->get();

        $documents = LabDocument::where('is_active', true)->latest()->get();

        return view('jadwal', compact('laboratory', 'schedules', 'documents'));
    }
}
