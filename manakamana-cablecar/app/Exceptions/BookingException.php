<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** Business-rule violation during a sale or cancellation; message is safe to show to staff. */
final class BookingException extends RuntimeException {}
