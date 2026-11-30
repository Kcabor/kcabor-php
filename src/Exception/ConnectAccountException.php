<?php

declare(strict_types=1);

namespace Kcabor\Exception;

/**
 * A Kcabor Connect refusal (403): the connected account cannot be used for this request, or the platform
 * cannot use Connect. It extends PermissionException, so existing catch blocks still work. Read $errorCode:
 * account_not_active, account_restricted, scope_not_granted, platform_not_approved or connect_not_enabled.
 *
 * Other Connect errors keep their usual class: account_not_found (404) and account_header_not_allowed (400)
 * are InvalidRequestException; delivery_managed_by_platform, individual_limit_exceeded and the rest read from $errorCode.
 */
class ConnectAccountException extends PermissionException
{
    public const CODES = ['account_not_active', 'account_restricted', 'scope_not_granted', 'platform_not_approved', 'connect_not_enabled'];
}
