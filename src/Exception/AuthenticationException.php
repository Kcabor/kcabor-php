<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * The key or access token is missing, invalid, revoked or expired (401).
 */
class AuthenticationException extends KcaborException {}
