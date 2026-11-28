<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * The key may not do this: scope, IP, approval, suspension or product access (403).
 */
class PermissionException extends KcaborException {}
