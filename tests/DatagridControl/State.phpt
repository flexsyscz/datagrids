<?php

declare(strict_types=1);

use Nextras\Orm\Collection\ICollection;
use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


/**
 * @return list<string>
 */
function column(DomQuery $dom, int $index): array
{
	return array_map(
		fn($td) => domText($td),
		$dom->xpath("//tbody/tr/td[$index]"), // :nth-child needs PHP 8.4+ in Tester
	);
}


test('sorting a new column starts ascending', function () {
	$harness = new Harness(5);
	$harness->render(['do' => 'grid-sort', 'grid-by' => 'price', 'grid-order' => ICollection::DESC, 'grid-sortBy' => 'title']);

	$grid = $harness->presenter['grid'];
	Assert::same('price', $grid->sortBy);
	Assert::same(ICollection::ASC, $grid->order);
});


test('sorting the same column toggles direction', function () {
	$harness = new Harness(5);
	$harness->render(['do' => 'grid-sort', 'grid-by' => 'price', 'grid-sortBy' => 'price', 'grid-order' => ICollection::ASC]);
	Assert::same(ICollection::DESC, $harness->presenter['grid']->order);

	$harness->render(['do' => 'grid-sort', 'grid-by' => 'price', 'grid-sortBy' => 'price', 'grid-order' => ICollection::DESC]);
	Assert::same(ICollection::ASC, $harness->presenter['grid']->order);
});


test('sorted output', function () {
	$dom = DomQuery::fromHtml((new Harness(5))->render(['grid-sortBy' => 'price', 'grid-order' => ICollection::DESC]));
	Assert::same(['35', '28', '21', '14', '7'], column($dom, 2));
});


test('invalid order falls back to ascending', function () {
	$harness = new Harness(5);
	$dom = DomQuery::fromHtml($harness->render(['grid-sortBy' => 'price', 'grid-order' => 'DROP TABLE']));

	Assert::same(ICollection::ASC, $harness->presenter['grid']->order);
	Assert::same(['7', '14', '21', '28', '35'], column($dom, 2));
});


test('sorting by unknown or virtual column is ignored', function () {
	$harness = new Harness(3, function (TestDatagrid $grid, BooksRepository $books) {
		$grid->setCollection($books->findAll(), 10)->getTable()
			->addColumn('title')
			->addColumn('virtual', true, fn($row) => 'v');
	});

	$dom = DomQuery::fromHtml($harness->render(['grid-sortBy' => 'virtual']));
	Assert::null($harness->presenter['grid']->sortBy);
	Assert::same(['Book 1', 'Book 2', 'Book 3'], column($dom, 1));

	$harness->render(['grid-sortBy' => 'nonexistent']);
	Assert::null($harness->presenter['grid']->sortBy);
});


test('items per page accepts only presets or default', function () {
	$harness = new Harness(600);

	$dom = DomQuery::fromHtml($harness->render(['grid-itemsPerPage' => 50]));
	Assert::count(50, $dom->find('tbody tr'));

	$dom = DomQuery::fromHtml($harness->render(['grid-itemsPerPage' => 10]));
	Assert::count(10, $dom->find('tbody tr'));

	$dom = DomQuery::fromHtml($harness->render(['grid-itemsPerPage' => 1000000]));
	Assert::count(10, $dom->find('tbody tr'));
	Assert::null($harness->presenter['grid']->itemsPerPage);
});


test('page out of range is clamped', function () {
	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => 999]));
	Assert::contains('21 - 25 of 25', domText($dom->find('tfoot')[0]));

	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => -5]));
	Assert::contains('1 - 10 of 25', domText($dom->find('tfoot')[0]));
});
