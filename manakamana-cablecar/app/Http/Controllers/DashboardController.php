<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Booking;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $user = $request->user();
        $today = CarbonImmutable::today();

        $summary = $user->hasRole(Role::Gatekeeper)
            ? null
            : $reports->summary($today, $today, $user->isSupervisor() ? null : $user->id);

        $recent = $user->can('sell-tickets')
            ? Booking::query()
                ->with('seller:id,name')
                ->when(! $user->isSupervisor(), fn ($q) => $q->where('sold_by', $user->id))
                ->latest()->limit(10)->get()
            : collect();

        return view('dashboard', [
            'summary' => $summary,
            'boarded' => $reports->boardedToday(),
            'recent' => $recent,
        ]);
    }
}
