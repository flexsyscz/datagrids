<?php

declare(strict_types=1);

use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


function text(DomQuery $dom, string $selector): string
{
	$nodes = $dom->find($selector);
	Assert::true(count($nodes) > 0, "Selector '$selector' not found");

	return domText($nodes[0]);
}


test('results range on last page does not exceed item count', function () {
	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => 3]));
	Assert::contains('21 - 25 of 25', text($dom, 'tfoot'));
});


test('results range on middle page', function () {
	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => 2]));
	Assert::contains('11 - 20 of 25', text($dom, 'tfoot'));
});


test('next page button is disabled on last page, previous on first page', function () {
	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => 3]));
	$items = $dom->find('.pagination li');
	Assert::notContains('disabled', (string) $items[0]['class']);
	Assert::contains('disabled', (string) $items[count($items) - 1]['class']);

	$dom = DomQuery::fromHtml((new Harness(25))->render(['grid-page' => 1]));
	$items = $dom->find('.pagination li');
	Assert::contains('disabled', (string) $items[0]['class']);
	Assert::notContains('disabled', (string) $items[count($items) - 1]['class']);
});


test('row counter continues across pages', function () {
	$harness = new Harness(25, function (TestDatagrid $grid, BooksRepository $books) {
		$grid->setCollection($books->findAll(), 10)->showCounter()->getTable()->addColumn('title');
	});

	$dom = DomQuery::fromHtml($harness->render(['grid-page' => 2]));
	Assert::same('11.', domText($dom->xpath('//tbody/tr[1]/td[1]')[0]));
});


test('colspan matches number of columns', function () {
	$dom = DomQuery::fromHtml((new Harness(25))->render());
	Assert::same('2', (string) $dom->find('tfoot td')[0]['colspan']);

	$harness = new Harness(25, function (TestDatagrid $grid, BooksRepository $books) {
		$grid->setCollection($books->findAll(), 10)->showCounter()->getTable()->addColumn('title')->addColumn('price');
	});
	$dom = DomQuery::fromHtml($harness->render());
	Assert::same('3', (string) $dom->find('tfoot td')[0]['colspan']);
});


test('empty collection renders no-results row', function () {
	$dom = DomQuery::fromHtml((new Harness(0))->render());
	Assert::true($dom->has('tbody tr.datagrid-no-results'));
	Assert::same('no results found', text($dom, 'tbody tr.datagrid-no-results'));
	Assert::same('2', (string) $dom->find('tbody tr.datagrid-no-results td')[0]['colspan']);
});


test('datagrid id is deterministic', function () {
	$first = DomQuery::fromHtml((new Harness(5))->render());
	$second = DomQuery::fromHtml((new Harness(5))->render());
	Assert::same('datagrid_grid', (string) $first->find('.datagrid')[0]['id']);
	Assert::same((string) $first->find('.datagrid')[0]['id'], (string) $second->find('.datagrid')[0]['id']);
});


test('virtual column without sorter has no sort link', function () {
	$harness = new Harness(5, function (TestDatagrid $grid, BooksRepository $books) {
		$grid->setCollection($books->findAll(), 10)->getTable()
			->addColumn('title')
			->addColumn('virtual', true, fn($row) => 'v' . $row->id);
	});

	$dom = DomQuery::fromHtml($harness->render());
	Assert::count(1, $dom->find('thead th a'));
	Assert::same('Virtual', domText($dom->xpath('//thead/tr[1]/th[2]')[0]));
	Assert::same('v1', domText($dom->xpath('//tbody/tr[1]/td[2]')[0]));
});
