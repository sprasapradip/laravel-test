<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketToken;
use Illuminate\View\View;

/**
 * Public, read-only ticket status page (what a passenger sees when scanning their QR with a phone).
 * Never consumes the ticket and exposes no personal data.
 */
final class VerifyController extends Controller
{
    public function __invoke(string $payload): View
    {
        $code = TicketToken::verify($payload);
        $ticket = $code ? Ticket::query()->with('category:id,name')->where('code', $code)->first() : null;

        return view('verify', ['ticket' => $ticket, 'valid' => $ticket !== null]);
    }
}
