<?php

declare(strict_types=1);

use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


test('datagrid without filter renders data, but no form, filter row or toolbar', function () {
	$dom = DomQuery::fromHtml((new Harness(5, null, false))->render());

	Assert::count(5, $dom->find('tbody tr'));
	Assert::false($dom->has('form'));
	Assert::false($dom->has('.datagrid-filter'));
	Assert::false($dom->has('.btn-toolbar'));
	Assert::count(1, $dom->find('thead tr'));
});


test('datagrid with filter renders form, filter row and toolbar', function () {
	$dom = DomQuery::fromHtml((new Harness(5))->render());

	Assert::true($dom->has('form.datagrid-filter-form table thead tr.datagrid-filter input[name=title]'));
	Assert::true($dom->has('form .btn-toolbar input[type=submit]'));
	Assert::count(2, $dom->find('thead tr'));
});


test('sorting and paging work without filter', function () {
	$harness = new Harness(25, null, false);

	$dom = DomQuery::fromHtml($harness->render(['grid-page' => 3]));
	Assert::contains('21 - 25 of 25', domText($dom->find('tfoot')[0]));

	$dom = DomQuery::fromHtml($harness->render(['do' => 'grid-sort', 'grid-by' => 'price']));
	Assert::same('5', domText($dom->xpath('//tbody/tr[1]/td[2]')[0])); // the lowest price
});


test('selection works without filter', function () {
	$processed = [];
	$harness = new Harness(5, function (TestDatagrid $grid, BooksRepository $books) use (&$processed): void {
		$grid->onSelect[] = function (array $rows) use (&$processed): void {
			$processed = array_map(fn($book) => $book->id, array_values($rows));
		};
		$grid->setCollection($books->findAll(), 10)->getTable()->addColumn('title');
	}, false);

	$dom = DomQuery::fromHtml($harness->render());
	Assert::true($dom->has('.btn-toolbar .process-selection-btn'));
	Assert::false($dom->has('.btn-toolbar input'));

	$harness->json(['do' => 'grid-toggleRow', 'grid-id' => 3], ['state' => 'true']);
	$harness->render(['do' => 'grid-processSelection']);
	Assert::same([3], $processed);
});


test('custom toolbar is displayed without filter', function () {
	$harness = new Harness(5, function (TestDatagrid $grid, BooksRepository $books): void {
		$grid->setCollection($books->findAll(), 10)
			->setCustomToolbar(Nette\Utils\Html::el('a', ['id' => 'custom'])->setText('Add'))
			->getTable()->addColumn('title');
	}, false);

	$dom = DomQuery::fromHtml($harness->render());
	Assert::same('Add', domText($dom->find('#custom')[0]));
	Assert::false($dom->has('.btn-toolbar'));
});
