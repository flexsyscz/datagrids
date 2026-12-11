<?php

declare(strict_types=1);

namespace Flexsyscz\Datagrids\Exceptions;


/**
 * Extends the legacy exception, so existing catch blocks keep working.
 */
final class ColumnAlreadyRegistered extends \Flexsyscz\Database\Exceptions\ColumnAlreadyRegistered
{
}
