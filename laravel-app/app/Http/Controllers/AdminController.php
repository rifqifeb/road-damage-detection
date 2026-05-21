<?php

namespace App\Http\Controllers;

use App\Models\RoadReport;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * GET /admin/reports — List all reports with optional status filter.
     */
    public function index(Request $request): View
    {
        $query = RoadReport::with('user')->latestFirst();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->paginate(20)->withQueryString();

        return view('admin.reports', [
            'reports'       => $reports,
            'statusFilter'  => $request->status,
            'statuses'      => RoadReport::STATUSES,
        ]);
    }

    /**
     * PATCH /admin/reports/{report}/status — Update report status.
     */
    public function updateStatus(Request $request, RoadReport $report): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', RoadReport::STATUSES),
        ]);

        $report->update(['status' => $request->status]);

        return back()->with('success', "Status laporan #$report->id berhasil diperbarui.");
    }
}
