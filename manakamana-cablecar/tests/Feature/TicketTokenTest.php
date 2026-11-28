<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\TicketToken;
use Tests\TestCase;

final class TicketTokenTest extends TestCase
{
    public function test_payload_round_trips(): void
    {
        $code = TicketToken::generateCode();
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{10}$/', $code);
        $this->assertSame($code, TicketToken::verify(TicketToken::payload($code)));
    }

    public function test_accepts_verification_url_and_lowercase(): void
    {
        $code = TicketToken::generateCode();
        $url = 'https://tickets.example.com/v/'.TicketToken::payload($code);

        $this->assertSame($code, TicketToken::verify($url));
        $this->assertSame($code, TicketToken::verify(strtolower(TicketToken::payload($code))));
    }

    public function test_rejects_tampered_payload(): void
    {
        $payload = TicketToken::payload('ABCDEFGHJK');
        $tampered = substr_replace($payload, 'M', 5, 1);

        $this->assertNull(TicketToken::verify($tampered));
        $this->assertNull(TicketToken::verify('garbage'));
        $this->assertNull(TicketToken::verify(''));
    }

    public function test_signature_depends_on_app_key(): void
    {
        $payload = TicketToken::payload('ABCDEFGHJK');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->assertNull(TicketToken::verify($payload));
    }
}
