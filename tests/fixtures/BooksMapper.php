<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nextras\Orm\Mapper\Memory\ArrayMapper;


/**
 * @extends ArrayMapper<Book>
 */
final class BooksMapper extends ArrayMapper
{
	/** @var array<mixed> */
	private array $storage = [];


	protected function readData(): array
	{
		return $this->storage;
	}


	protected function saveData(array $data): void
	{
		$this->storage = $data;
	}
}
