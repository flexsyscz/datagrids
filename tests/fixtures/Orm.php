<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nette\Caching\Cache;
use Nette\Caching\Storages\MemoryStorage;
use Nextras\Orm\Collection\ICollection;
use Nextras\Orm\Model\SimpleModelFactory;


final class Orm
{
	/**
	 * Creates in-memory repository with $count books (id 1..$count, title "Book N", price = (N * 7) % 100).
	 */
	public static function createBooks(int $count): BooksRepository
	{
		$repository = new BooksRepository(new BooksMapper());
		(new SimpleModelFactory(new Cache(new MemoryStorage()), ['books' => $repository]))->create();

		for ($i = 1; $i <= $count; $i++) {
			$book = new Book();
			$book->id = $i;
			$book->title = 'Book ' . $i;
			$book->price = ($i * 7) % 100;
			$repository->persist($book);
		}

		$repository->flush();
		return $repository;
	}


	/**
	 * @return ICollection<Book>
	 */
	public static function collection(int $count): ICollection
	{
		return self::createBooks($count)->findAll();
	}
}
