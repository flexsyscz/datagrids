<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Tracy\ILogger;


final class NullLogger implements ILogger
{
	public function log(mixed $value, string $level = self::INFO)
	{
		return null;
	}
}
