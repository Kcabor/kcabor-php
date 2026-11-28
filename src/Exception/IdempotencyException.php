<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * The Idempotency-Key was reused with a different body, or the first request is still running.
 */
class IdempotencyException extends KcaborException {}
