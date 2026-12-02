<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PackageAvailabilityController extends Controller
{
    public function update(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $ownedPackage = $request->user()
            ->vendorPackages()
            ->findOrFail($package->id);
        $ownedPackage->update(['is_active' => $validated['is_active']]);

        $availability = $ownedPackage->is_active ? 'tersedia' : 'tidak tersedia';

        return redirect()->route('vendor.dashboard')
            ->with('success', "Paket {$ownedPackage->name} sekarang {$availability} untuk booking.");
    }
}
