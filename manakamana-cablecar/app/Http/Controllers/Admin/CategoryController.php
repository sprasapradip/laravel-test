<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TripType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Requests\FareRequest;
use App\Models\Fare;
use App\Models\TicketCategory;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class CategoryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('manage-settings');

        $categories = TicketCategory::query()->ordered()->with('fares')->get();

        return view('admin.categories.index', ['categories' => $categories, 'tripTypes' => TripType::cases()]);
    }

    public function create(): View
    {
        $this->authorize('manage-settings');

        return view('admin.categories.form', ['category' => new TicketCategory(['is_active' => true]), 'tripTypes' => TripType::cases()]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = DB::transaction(function () use ($data, $request) {
            $category = TicketCategory::create(collect($data)->except('fares')->all());

            foreach (TripType::cases() as $type) {
                $amount = $data['fares'][$type->value] ?? null;
                if ($amount !== null && $amount !== '') {
                    $category->fares()->create([
                        'trip_type' => $type,
                        'amount' => Money::toPaisa($amount),
                        'effective_from' => today()->toDateString(),
                        'created_by' => $request->user()->id,
                    ]);
                }
            }

            return $category;
        });

        $this->audit->log('category.created', $category, ['code' => $category->code]);

        return redirect()->route('admin.categories.edit', $category)->with('status', 'Category created.');
    }

    public function edit(TicketCategory $category): View
    {
        $this->authorize('manage-settings');
        $category->load(['fares' => fn ($q) => $q->orderByDesc('effective_from'), 'fares.creator:id,name']);

        return view('admin.categories.form', ['category' => $category, 'tripTypes' => TripType::cases()]);
    }

    public function update(CategoryRequest $request, TicketCategory $category): RedirectResponse
    {
        $before = $category->only(['code', 'name', 'is_active', 'requires_id_proof']);
        $category->update($request->validated());

        $this->audit->log('category.updated', $category, ['before' => $before, 'after' => $category->only(array_keys($before))]);

        return redirect()->route('admin.categories.edit', $category)->with('status', 'Category updated.');
    }

    public function storeFare(FareRequest $request, TicketCategory $category): RedirectResponse
    {
        $fare = $category->fares()->create([
            'trip_type' => $request->enum('trip_type', TripType::class),
            'amount' => Money::toPaisa($request->input('amount')),
            'effective_from' => $request->input('effective_from'),
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('fare.created', $fare, [
            'category' => $category->code, 'trip_type' => $fare->trip_type->value,
            'amount' => $fare->amount, 'effective_from' => $fare->effective_from->toDateString(),
        ]);

        return back()->with('status', 'Fare scheduled.');
    }

    /** Only future fares may be removed; fares already in force are part of sales history. */
    public function destroyFare(TicketCategory $category, Fare $fare): RedirectResponse
    {
        $this->authorize('manage-settings');
        abort_unless($fare->ticket_category_id === $category->id, 404);

        if ($fare->effective_from->lte(today())) {
            return back()->withErrors(['fare' => 'Fares already in effect cannot be deleted. Schedule a new fare instead.']);
        }

        $this->audit->log('fare.deleted', $fare, $fare->only(['trip_type', 'amount', 'effective_from']));
        $fare->delete();

        return back()->with('status', 'Scheduled fare removed.');
    }
}
