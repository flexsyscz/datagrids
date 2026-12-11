<?php

declare(strict_types=1);

namespace Flexsyscz\Database\Exceptions;

use InvalidArgumentException;


/**
 * @deprecated use \Flexsyscz\Datagrids\Exceptions\ColumnAlreadyRegistered (kept for backward compatibility, will be removed in 3.0)
 */
class ColumnAlreadyRegistered extends InvalidArgumentException
{
}
