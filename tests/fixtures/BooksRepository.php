<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nextras\Orm\Repository\Repository;


/**
 * @extends Repository<Book>
 */
final class BooksRepository extends Repository
{
	public static function getEntityClassNames(): array
	{
		return [Book::class];
	}
}
