<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nette\Http\Session;


/**
 * Session stored only in $_SESSION array, without native session_start() (which fails in CLI after output).
 */
final class ArraySession extends Session
{
	public function start(): void
	{
		$this->autoStart(true);
	}


	public function autoStart(bool $forWrite): void
	{
		if (!isset($_SESSION) || !is_array($_SESSION)) {
			$_SESSION = [];
		}
	}


	public function exists(): bool
	{
		return true;
	}


	public function isStarted(): bool
	{
		return true;
	}


	public function close(): void
	{
	}


	public function getId(): string
	{
		return 'test';
	}
}
