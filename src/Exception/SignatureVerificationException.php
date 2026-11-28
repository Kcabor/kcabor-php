<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * A webhook's Kcabor-Signature header is missing, malformed, outside the tolerance window or does not match.
 */
class SignatureVerificationException extends KcaborException {}
