<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('manage-settings');

        $filters = $request->validate(['action' => ['nullable', 'string', 'max:60']]);

        $logs = AuditLog::query()
            ->with('user:id,name,username')
            ->when($filters['action'] ?? null, fn ($q, string $a) => $q->where('action', 'like', $a.'%'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit', compact('logs', 'filters'));
    }
}
