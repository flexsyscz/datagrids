<?php

declare(strict_types=1);

use Nette\Application\BadRequestException;
use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\Book;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


/**
 * @param list<int>|null $defaultSelection
 * @param array<Book[]> $processed
 */
function selectableHarness(int $count, ?array $defaultSelection = null, ?array &$processed = null): Harness
{
	$processed = [];
	return new Harness($count, function (TestDatagrid $grid, BooksRepository $books) use ($defaultSelection, &$processed) {
		$grid->onSelect[] = function (array $rows) use (&$processed) {
			$processed[] = $rows;
		};

		if ($defaultSelection !== null) {
			$grid->setDefaultSelection($defaultSelection);
		}

		$grid->setCollection($books->findAll(), 10)->getTable()->addColumn('title');
	});
}


/**
 * @return list<string>
 */
function selectedRowIds(DomQuery $dom): array
{
	return array_map(fn($input) => (string) $input['id'], $dom->find('tbody input[checked]'));
}


test('default selection marks the right rows', function () {
	$dom = DomQuery::fromHtml(selectableHarness(5, [2, 4])->render());

	Assert::same(['_dgRow_grid_2', '_dgRow_grid_4'], selectedRowIds($dom));
	Assert::same('2', trim((string) $dom->find('.datagrid-selected-count')[0]));
});


test('deselecting all rows does not restore default selection', function () {
	$harness = selectableHarness(5, [2]);
	$harness->render();

	Assert::same(['selected' => false, 'total' => 0], $harness->json(['do' => 'grid-toggleRow', 'grid-id' => 2], ['state' => 'false']));

	$dom = DomQuery::fromHtml($harness->render());
	Assert::same([], selectedRowIds($dom));
});


test('toggle row and toggle all', function () {
	$harness = selectableHarness(5);

	Assert::same(['selected' => true, 'total' => 1], $harness->json(['do' => 'grid-toggleRow', 'grid-id' => 3], ['state' => 'true']));
	Assert::same(['_dgRow_grid_3'], selectedRowIds(DomQuery::fromHtml($harness->render())));

	Assert::same(['count' => 5, 'total' => 5], $harness->json(['do' => 'grid-toggleAllRows'], ['state' => 'true']));
	$dom = DomQuery::fromHtml($harness->render());
	Assert::count(5, selectedRowIds($dom));
	Assert::true($dom->has('thead input[checked]'));

	Assert::same(['count' => 0, 'total' => 0], $harness->json(['do' => 'grid-toggleAllRows'], ['state' => 'false']));
	Assert::same([], selectedRowIds(DomQuery::fromHtml($harness->render())));
});


test('toggle signals require POST', function () {
	$harness = selectableHarness(5);

	Assert::exception(
		fn() => $harness->run(['do' => 'grid-toggleRow', 'grid-id' => 3]),
		BadRequestException::class,
	);
	Assert::exception(
		fn() => $harness->run(['do' => 'grid-toggleAllRows']),
		BadRequestException::class,
	);
});


test('process selection passes selected entities, empty selection passes empty array', function () {
	$harness = selectableHarness(5, null, $processed);

	$harness->render(['do' => 'grid-processSelection']);
	Assert::same([[]], $processed);

	$harness->json(['do' => 'grid-toggleRow', 'grid-id' => 2], ['state' => 'true']);
	$harness->json(['do' => 'grid-toggleRow', 'grid-id' => 5], ['state' => 'true']);
	$harness->render(['do' => 'grid-processSelection']);

	Assert::count(2, $processed);
	Assert::same([2, 5], array_map(fn(Book $book) => $book->id, array_values($processed[1])));
});


test('two datagrids on one page do not share selection', function () {
	$harness = selectableHarness(5);
	$harness->json(['do' => 'grid-toggleRow', 'grid-id' => 1], ['state' => 'true']);

	// legacy id (see below) is duplicated with two datagrids, which HTML parser on PHP < 8.4 reports
	$html = str_replace(' id="numberOfSelectedRows"', '', $harness->render(['two' => 1]));
	$dom = DomQuery::fromHtml($html);
	Assert::same(['_dgRow_grid_1'], selectedRowIds($dom));
	Assert::same('1', trim((string) $dom->find('#datagrid_grid .datagrid-selected-count')[0]));
	Assert::same('0', trim((string) $dom->find('#datagrid_grid2 .datagrid-selected-count')[0]));
});


test('counter keeps id required by JS package < 2.1.1', function () {
	$dom = DomQuery::fromHtml(selectableHarness(5)->render());
	Assert::true($dom->has('.datagrid-selected-count#numberOfSelectedRows'));
});
