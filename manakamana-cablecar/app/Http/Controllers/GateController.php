<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Station;
use App\Http\Requests\ScanTicketRequest;
use App\Models\TicketScan;
use App\Services\GateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class GateController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('scan-tickets');
        $user = $request->user();

        $recent = TicketScan::query()
            ->with('ticket.category')
            ->where('scanned_by', $user->id)
            ->latest('created_at')->limit(15)->get();

        return view('gate.index', [
            'stations' => Station::options(),
            'lockedStation' => $user->isSupervisor() ? null : $user->station,
            'recent' => $recent,
        ]);
    }

    public function scan(ScanTicketRequest $request, GateService $gate): JsonResponse
    {
        $outcome = $gate->scan(
            $request->string('payload')->value(),
            $request->station(),
            $request->user(),
            $request->ip(),
            $request->userAgent(),
        );

        // 200 for both accept & reject: a rejection is a valid business answer, not an HTTP error.
        return response()->json($outcome->toArray());
    }
}
