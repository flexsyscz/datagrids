<?php

declare(strict_types=1);

use Flexsyscz\Datagrids\Core\Column;
use Nextras\Orm\Collection\ICollection;
use Tester\Assert;
use Tests\Fixtures\Orm;

require __DIR__ . '/../bootstrap.php';


test('render without renderer returns value, virtual column returns null', function () {
	$book = Orm::collection(1)->fetch();
	Assert::same('Book 1', (new Column('title', false))->render($book, 'Book 1'));
	Assert::null((new Column('virtual', true))->render($book));
});


test('renderer gets (value, row) for regular and (row) for virtual column', function () {
	$book = Orm::collection(1)->fetch();

	$column = (new Column('title', false))->setRenderer(fn($value, $row) => strtoupper($value) . '#' . $row->id);
	Assert::same('BOOK 1#1', $column->render($book, 'Book 1'));

	$virtual = (new Column('virtual', true))->setRenderer(fn($row) => 'v' . $row->id);
	Assert::same('v1', $virtual->render($book));
});


test('exception thrown inside renderer is not swallowed', function () {
	$book = Orm::collection(1)->fetch();
	$column = (new Column('title', false))->setRenderer(function () {
		throw new Nette\InvalidArgumentException('renderer failed');
	});

	Assert::exception(fn() => $column->render($book, 'x'), Nette\InvalidArgumentException::class, 'renderer failed');
});


test('sortable flag', function () {
	Assert::true((new Column('title', false))->isSortable());
	Assert::false((new Column('virtual', true))->isSortable());
	Assert::true((new Column('virtual', true))->setSorter(fn(ICollection $c) => $c)->isSortable());

	Assert::false((new Column('title', false))->setSortable(false)->isSortable());
	Assert::false((new Column('title', false))->setSorter(fn(ICollection $c) => $c)->setSortable(false)->isSortable());
	Assert::false((new Column('virtual', true))->setSortable(true)->isSortable()); // nothing to sort by
});


test('sort by property', function () {
	$collection = Orm::collection(5);
	$sorted = (new Column('price', false))->sort($collection, ICollection::DESC);
	Assert::same([35, 28, 21, 14, 7], array_values($sorted->fetchPairs(null, 'price')));
});


test('custom sorter receives collection and order', function () {
	$collection = Orm::collection(5);
	$column = (new Column('virtual', true))
		->setSorter(fn(ICollection $c, string $order) => $c->orderBy('id', $order === ICollection::ASC ? ICollection::DESC : ICollection::ASC));

	Assert::same([5, 4, 3, 2, 1], array_values($column->sort($collection, ICollection::ASC)->fetchPairs(null, 'id')));
});


test('exception thrown inside sorter is not swallowed', function () {
	$column = (new Column('title', false))->setSorter(function () {
		throw new Nette\InvalidArgumentException('sorter failed');
	});

	Assert::exception(fn() => $column->sort(Orm::collection(1)), Nette\InvalidArgumentException::class, 'sorter failed');
});


test('virtual column without sorter leaves collection untouched', function () {
	$collection = Orm::collection(3);
	Assert::same($collection, (new Column('virtual', true))->sort($collection));
});
