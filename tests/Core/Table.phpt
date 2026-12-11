<?php

declare(strict_types=1);

use Flexsyscz\Datagrids\Core\Table;
use Nette\Utils\Paginator;
use Nextras\Orm\Collection\ICollection;
use Tester\Assert;
use Tests\Fixtures\Orm;

require __DIR__ . '/../bootstrap.php';


function createTable(int $count, int $perPage = 10, int $page = 1): Table
{
	$collection = Orm::collection($count);
	$paginator = (new Paginator())->setItemsPerPage($perPage)->setItemCount($count)->setPage($page);

	return new Table($collection, $paginator);
}


test('duplicate column throws exception catchable by new and legacy class', function () {
	$table = createTable(1)->addColumn('title');

	Assert::exception(fn() => $table->addColumn('title'), Flexsyscz\Datagrids\Exceptions\ColumnAlreadyRegistered::class, "Column 'title' is already registered.");
	Assert::exception(fn() => $table->addColumn('title'), Flexsyscz\Database\Exceptions\ColumnAlreadyRegistered::class);
});


test('items per page presets contain custom default', function () {
	Assert::same([10, 25, 50, 100, 200, 500], createTable(1, 10)->getItemsPerPagePresets());
	Assert::same(Table::ItemsPerPagePresets, createTable(1, 50)->getItemsPerPagePresets());
});


test('rows are paginated', function () {
	$rows = createTable(25, 10, 3)->getRows();
	Assert::same([21, 22, 23, 24, 25], array_map(fn($row) => $row->id, array_values($rows)));
});


test('sort ignores unknown and non-sortable columns', function () {
	$table = createTable(3)
		->addColumn('price')
		->addColumn('virtual', true);

	Assert::true($table->isSortable('price'));
	Assert::false($table->isSortable('virtual'));
	Assert::false($table->isSortable('unknown'));

	$table->sort('unknown')->sort('virtual'); // must not throw
	Assert::same([1, 2, 3], array_map(fn($row) => $row->id, array_values($table->getRows())));

	$table->sort('price', ICollection::DESC);
	Assert::same([21, 14, 7], array_map(fn($row) => $row->price, array_values($table->getRows())));
});


test('row and cell formatters', function () {
	$table = createTable(1)
		->addRowFormatter(fn($row) => 'row-' . $row->id)
		->addRowFormatter(fn() => 'second')
		->addCellFormatter(fn(string $name, $row) => $name . '-' . $row->id);

	$book = $table->getRows()[0];
	Assert::same('row-1 second', $table->formatRow($book));
	Assert::same('title-1', $table->formatCell('title', $book));
});
