<?php

declare(strict_types=1);

use Nette\Utils\Html;
use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\BooksRepository;
use Tests\Fixtures\Harness;
use Tests\Fixtures\TestDatagrid;

require __DIR__ . '/../bootstrap.php';


/**
 * @param Closure(Flexsyscz\Datagrids\Core\Table): mixed $columns
 */
function columnsHarness(Closure $columns): Harness
{
	return new Harness(5, function (TestDatagrid $grid, BooksRepository $books) use ($columns): void {
		$columns($grid->setCollection($books->findAll(), 10)->getTable());
	});
}


function headerCell(string $html, int $index): SimpleXMLElement
{
	return DomQuery::fromHtml($html)->xpath("//thead/tr[1]/th[$index]")[0];
}


test('label replaces translation and is not translated', function () {
	$html = columnsHarness(fn($table) => $table
		->addColumn('title', label: 'columns.price')
		->addColumn('price'))->render();

	Assert::same('columns.price', domText(headerCell($html, 1)));
	Assert::same('Price', domText(headerCell($html, 2)));
});


test('label of sortable column is a link', function () {
	$html = columnsHarness(fn($table) => $table->addColumn('title', label: 'Name'))->render();
	Assert::same('Name', domText(headerCell($html, 1)->xpath('.//a')[0]));
});


test('empty label', function () {
	$html = columnsHarness(fn($table) => $table->addColumn('virtual', virtual: true, label: ''))->render();
	Assert::same('', domText(headerCell($html, 1)));
});


test('text label is escaped, Html is not', function () {
	$html = columnsHarness(fn($table) => $table
		->addColumn('title', label: '<b>x</b>')
		->addColumn('price', label: Html::el('b')->setText('y')))->render();

	Assert::contains('&lt;b&gt;x&lt;/b&gt;', $html);
	Assert::contains('<b>y</b>', $html);
});


test('column with sortable: false has no link and cannot be sorted by URL', function () {
	$harness = columnsHarness(fn($table) => $table->addColumn('title')->addColumn('price', sortable: false));

	$html = $harness->render(['grid-sortBy' => 'price', 'grid-order' => 'DESC']);
	Assert::same('Price', domText(headerCell($html, 2)));
	Assert::count(0, headerCell($html, 2)->xpath('.//a'));
	Assert::count(1, headerCell($html, 1)->xpath('.//a'));
	Assert::null($harness->presenter['grid']->sortBy);
	Assert::contains('Book 1', domText(DomQuery::fromHtml($html)->xpath('//tbody/tr[1]')[0]));

	$html = $harness->render(['do' => 'grid-sort', 'grid-by' => 'price']);
	Assert::null($harness->presenter['grid']->sortBy);
	Assert::contains('Book 1', domText(DomQuery::fromHtml($html)->xpath('//tbody/tr[1]')[0]));
});
