<?php

declare(strict_types=1);

use Nette\Application\Responses\RedirectResponse;
use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


/**
 * @param Closure(list<int>, TestDatagrid): mixed|null $onSelect
 * @param list<int> $defaultSelection
 */
function createHarness(?Closure $onSelect = null, array $defaultSelection = []): Harness
{
	return new Harness(25, function (TestDatagrid $grid, BooksRepository $books) use ($onSelect, $defaultSelection): void {
		$grid->onSelect[] = function (array $rows) use ($grid, $onSelect): void {
			$onSelect && $onSelect(array_map(fn($book) => $book->id, array_values($rows)), $grid);
		};
		$grid->setDefaultSelection($defaultSelection);
		$grid->setCollection($books->findAll(), 10)->getTable()->addColumn('title');
	});
}


function filter(Harness $harness, string $title): void
{
	Assert::type(
		RedirectResponse::class,
		$harness->run(['do' => 'grid-filterForm-submit'], 'POST', ['title' => $title, '_submit' => 'Filter']),
	);
}


function toggle(Harness $harness, int $id, bool $state = true): array
{
	return $harness->json(['do' => 'grid-toggleRow', 'grid-id' => $id], ['state' => $state ? 'true' : 'false']);
}


function toggleAll(Harness $harness, bool $state = true): array
{
	return $harness->json(['do' => 'grid-toggleAllRows'], ['state' => $state ? 'true' : 'false']);
}


function dom(Harness $harness, array $params = []): DomQuery
{
	return DomQuery::fromHtml($harness->render($params));
}


/**
 * @return list<string>
 */
function counts(DomQuery $dom): array
{
	return array_map(domText(...), $dom->find('.datagrid-selected-count'));
}


test('rows selected with different filters are processed together', function () {
	$processed = null;
	$harness = createHarness(function (array $ids) use (&$processed): void {
		$processed = $ids;
	});

	filter($harness, 'Book 11');
	toggle($harness, 11);
	filter($harness, 'Book 2'); // 2, 20..25
	Assert::same(['count' => 7, 'total' => 8], toggleAll($harness));
	filter($harness, 'Book 5');
	toggle($harness, 5);

	$harness->render(['do' => 'grid-processSelection']);
	Assert::same([2, 5, 11, 20, 21, 22, 23, 24, 25], $processed);
});


test('toggle all adds and removes only filtered rows', function () {
	$harness = createHarness();
	toggle($harness, 3);
	toggle($harness, 22);

	filter($harness, 'Book 2');
	Assert::same(['count' => 7, 'total' => 8], toggleAll($harness));
	Assert::same(['count' => 0, 'total' => 1], toggleAll($harness, false));
	Assert::same(['1', '1'], counts(dom($harness)));
});


test('header checkbox is checked only when all filtered rows are selected', function () {
	$harness = createHarness();
	foreach ([3, 4, 5, 6, 7, 8, 9] as $id) {
		toggle($harness, $id);
	}

	filter($harness, 'Book 2'); // 7 rows, 7 other rows are selected
	Assert::false(dom($harness)->has('thead input[checked]'));

	toggleAll($harness);
	Assert::true(dom($harness)->has('thead input[checked]'));
});


test('notice about selected rows hidden by filter', function () {
	$harness = createHarness();
	toggle($harness, 3);
	toggle($harness, 4);
	toggle($harness, 22);
	Assert::false(dom($harness)->has('.datagrid-hidden-selection'));

	filter($harness, 'Book 2');
	$dom = dom($harness);
	Assert::same('Selected rows hidden by the filter: 2', domText($dom->find('.datagrid-hidden-selection')[0]));
	Assert::same(['3', '3'], counts($dom));
});


test('rows on other pages are not considered hidden', function () {
	$harness = createHarness();
	toggle($harness, 25);
	Assert::false(dom($harness)->has('.datagrid-hidden-selection'));
});


test('selected only displays selected rows regardless of filter', function () {
	$harness = createHarness();
	toggle($harness, 3);
	toggle($harness, 22);
	filter($harness, 'Book 2');

	$dom = dom($harness, ['grid-selectedOnly' => 1]);
	Assert::same(['Book 3', 'Book 22'], array_map(domText(...), $dom->xpath('//tbody/tr/td[2]')));
	Assert::false($dom->has('.datagrid-hidden-selection'));
	Assert::false($dom->has('thead input[type=checkbox]'));
});


test('row deselected in selected only mode can be selected again without reload', function () {
	$harness = createHarness();
	toggle($harness, 3);
	$params = ['do' => 'grid-toggleRow', 'grid-id' => 3, 'grid-selectedOnly' => 1];

	Assert::same(['selected' => false, 'total' => 0], $harness->json($params, ['state' => 'false']));
	Assert::true(dom($harness, ['grid-selectedOnly' => 1])->has('.datagrid-no-results'));
	Assert::same(['selected' => true, 'total' => 1], $harness->json($params, ['state' => 'true']));
});


test('filtering turns selected only mode off', function () {
	$harness = createHarness();
	$response = $harness->run(
		['do' => 'grid-filterForm-submit', 'grid-selectedOnly' => 1],
		'POST',
		['title' => 'Book 2', '_submit' => 'Filter'],
	);
	Assert::notContains('selectedOnly', $response->getUrl());
});


test('selected only is ignored when selection is turned off', function () {
	$harness = new Harness(5);
	Assert::count(5, dom($harness, ['grid-selectedOnly' => 1])->find('tbody tr'));
});


test('clear selection', function () {
	$harness = createHarness(null, [1, 2]);
	toggle($harness, 22);
	$response = $harness->run(['do' => 'grid-clearSelection', 'grid-selectedOnly' => 1]);
	Assert::type(RedirectResponse::class, $response);
	Assert::notContains('selectedOnly', $response->getUrl());
	Assert::same(['0', '0'], counts(dom($harness))); // default selection is not restored
});


test('selection is cleared after processing', function () {
	$harness = createHarness();
	toggle($harness, 3);
	Assert::same(['0', '0'], counts(dom($harness, ['do' => 'grid-processSelection'])));
});


test('selection is cleared when callback redirects', function () {
	$harness = createHarness(fn(array $ids, TestDatagrid $grid) => $grid->redirect('this'));
	toggle($harness, 3);

	$response = $harness->run(['do' => 'grid-processSelection', 'grid-selectedOnly' => 1]);
	Assert::type(RedirectResponse::class, $response);
	Assert::notContains('selectedOnly', $response->getUrl());
	Assert::same(['0', '0'], counts(dom($harness)));
});


test('callback can keep selection', function () {
	$harness = createHarness(function (array $ids, TestDatagrid $grid): void {
		$grid->keepSelection();
		$grid->redirect('this');
	});
	toggle($harness, 3);
	$harness->run(['do' => 'grid-processSelection']);
	Assert::same(['1', '1'], counts(dom($harness)));
});


test('selection is kept when callback fails', function () {
	$harness = createHarness(fn() => throw new RuntimeException('failed'));
	toggle($harness, 3);
	Assert::exception(fn() => $harness->run(['do' => 'grid-processSelection']), RuntimeException::class);
	Assert::same(['1', '1'], counts(dom($harness)));
});


test('processing in selected only mode without redirect displays all rows', function () {
	$harness = createHarness();
	toggle($harness, 3);
	$dom = dom($harness, ['do' => 'grid-processSelection', 'grid-selectedOnly' => 1]);
	Assert::count(10, $dom->find('tbody tr'));
	Assert::contains('1 - 10 of 25', domText($dom->find('tfoot')[0]));
});


test('first toggle extends default selection', function () {
	$harness = createHarness(null, [1, 2]);
	Assert::same(['selected' => true, 'total' => 3], toggle($harness, 3));
});


test('rows that no longer exist are not counted', function () {
	$harness = createHarness(null, [1, 999]);
	Assert::same(['1', '1'], counts(dom($harness)));
});
