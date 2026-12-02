<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $bookingCounts = $request->user()->vendorBookings()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count, COALESCE(SUM(CASE WHEN vendor_approved_at IS NOT NULL THEN 1 ELSE 0 END), 0) as approved_count, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as rejected_count',
                ['pending_vendor_approval', 'rejected'],
            )
            ->first();
        $pendingBookings = $request->user()->vendorBookings()
            ->where('status', 'pending_vendor_approval')
            ->with(['package', 'addons'])
            ->latest()
            ->paginate(10);
        $packages = $request->user()->vendorPackages()
            ->orderBy('name')
            ->get();

        return view('vendor.dashboard', [
            'bookingCounts' => $bookingCounts,
            'pendingBookings' => $pendingBookings,
            'packages' => $packages,
        ]);
    }
}
