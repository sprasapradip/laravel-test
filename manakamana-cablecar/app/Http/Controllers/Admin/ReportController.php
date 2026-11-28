<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $this->authorize('view-reports');
        [$from, $to, $sellerId] = $this->filters($request);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'sellerId' => $sellerId,
            'sellers' => User::query()->orderBy('name')->get(['id', 'name']),
            'report' => $reports->summary($from, $to, $sellerId),
        ]);
    }

    /** Streamed CSV so large date ranges don't exhaust memory. */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('view-reports');
        [$from, $to, $sellerId] = $this->filters($request);

        $filename = sprintf('bookings_%s_%s.csv', $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($from, $to, $sellerId): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['Booking No', 'Sold At', 'Station', 'Seller', 'Travel Date', 'Trip', 'Passengers', 'Payment', 'Reference', 'Taxable', 'VAT', 'Total', 'Status', 'Cancelled At', 'Cancel Reason']);

            Booking::query()
                ->with('seller:id,name')
                ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
                ->when($sellerId, fn ($q) => $q->where('sold_by', $sellerId))
                ->orderBy('id')
                ->chunkById(500, function ($chunk) use ($out): void {
                    foreach ($chunk as $b) {
                        fputcsv($out, array_map([self::class, 'csvSafe'], [
                            $b->booking_no, $b->created_at->format('Y-m-d H:i:s'), $b->sold_at_station->label(), $b->seller?->name,
                            $b->travel_date->toDateString(), $b->trip_type->label(), $b->passenger_count, $b->payment_method->label(),
                            $b->payment_reference, Money::toRupees($b->taxable_amount), Money::toRupees($b->vat_amount),
                            Money::toRupees($b->total_amount), $b->status->label(), $b->cancelled_at?->format('Y-m-d H:i:s'),
                            $b->status === BookingStatus::Cancelled ? $b->cancel_reason : null,
                        ]));
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @ prefixes). */
    public static function csvSafe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable,2:?int} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'seller' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $from = CarbonImmutable::parse($data['from'] ?? today()->toDateString());
        $to = CarbonImmutable::parse($data['to'] ?? $from->toDateString());

        // Cap range to one year to protect the DB.
        if ($from->diffInDays($to) > 366) {
            $to = $from->addDays(366);
        }

        return [$from, $to, isset($data['seller']) ? (int) $data['seller'] : null];
    }
}
