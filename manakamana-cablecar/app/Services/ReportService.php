<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ScanResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aggregated sales & boarding figures. All queries are single grouped SQL statements
 * hitting the (created_at, status) / (travel_date, status) indexes.
 */
final class ReportService
{
    /**
     * @return array{
     *   totals: object, by_payment: Collection<int, object>, by_category: Collection<int, object>,
     *   by_seller: Collection<int, object>, by_day: Collection<int, object>, scans: Collection<int, object>,
     *   cancelled: object
     * }
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to, ?int $sellerId = null): array
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();

        $paid = fn () => DB::table('bookings')
            ->where('bookings.status', BookingStatus::Paid->value)
            ->whereBetween('bookings.created_at', [$start, $end])
            ->when($sellerId, fn ($q) => $q->where('bookings.sold_by', $sellerId));

        $totals = $paid()->selectRaw('COUNT(*) as bookings, COALESCE(SUM(passenger_count),0) as passengers, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(taxable_amount),0) as taxable, COALESCE(SUM(vat_amount),0) as vat')->first();

        $byPayment = $paid()->selectRaw('payment_method, COUNT(*) as bookings, SUM(passenger_count) as passengers, SUM(total_amount) as total')
            ->groupBy('payment_method')->orderByDesc('total')->get();

        $byCategory = $paid()->join('booking_items', 'booking_items.booking_id', '=', 'bookings.id')
            ->selectRaw('booking_items.category_name, bookings.trip_type, SUM(booking_items.quantity) as quantity, SUM(booking_items.line_amount) as total')
            ->groupBy('booking_items.category_name', 'bookings.trip_type')->orderByDesc('total')->get();

        $bySeller = $paid()->join('users', 'users.id', '=', 'bookings.sold_by')
            ->selectRaw('users.name, users.username, bookings.payment_method, COUNT(*) as bookings, SUM(bookings.total_amount) as total')
            ->groupBy('users.name', 'users.username', 'bookings.payment_method')->orderBy('users.name')->get();

        $byDay = $paid()->selectRaw('DATE(created_at) as day, COUNT(*) as bookings, SUM(passenger_count) as passengers, SUM(total_amount) as total')
            ->groupByRaw('DATE(created_at)')->orderBy('day')->get();

        $cancelled = DB::table('bookings')
            ->where('status', BookingStatus::Cancelled->value)
            ->whereBetween('cancelled_at', [$start, $end])
            ->when($sellerId, fn ($q) => $q->where('sold_by', $sellerId))
            ->selectRaw('COUNT(*) as bookings, COALESCE(SUM(total_amount),0) as total')->first();

        $scans = DB::table('ticket_scans')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('station, direction, result, COUNT(*) as scans')
            ->groupBy('station', 'direction', 'result')->orderBy('station')->get();

        return [
            'totals' => $totals,
            'by_payment' => $byPayment,
            'by_category' => $byCategory,
            'by_seller' => $bySeller,
            'by_day' => $byDay,
            'scans' => $scans,
            'cancelled' => $cancelled,
        ];
    }

    /** Passengers boarded per direction today (for the dashboard). */
    public function boardedToday(): Collection
    {
        return DB::table('ticket_scans')
            ->where('result', ScanResult::Accepted->value)
            ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->selectRaw('direction, COUNT(*) as passengers')
            ->groupBy('direction')
            ->pluck('passengers', 'direction');
    }
}
