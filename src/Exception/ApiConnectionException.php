<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * The request never got an HTTP response (DNS, TLS, timeout, connection reset).
 */
class ApiConnectionException extends KcaborException {}
