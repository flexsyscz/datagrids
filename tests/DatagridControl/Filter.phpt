<?php

declare(strict_types=1);

use Nette\Application\Responses\RedirectResponse;
use Tester\Assert;
use Tester\DomQuery;
use Tests\Fixtures\Harness;

require __DIR__ . '/../bootstrap.php';


/**
 * @param array<string, mixed> $post
 */
function submitFilter(Harness $harness, array $post, array $params = []): RedirectResponse
{
	$response = $harness->run($params + ['do' => 'grid-filterForm-submit'], 'POST', $post);
	Assert::type(RedirectResponse::class, $response);

	return $response;
}


test('filter is applied and redirect resets page', function () {
	$harness = new Harness(25);
	$response = submitFilter($harness, ['title' => 'Book 1', '_submit' => 'Filter'], ['grid-page' => 2]);
	Assert::notContains('grid-page', $response->getUrl());

	$dom = DomQuery::fromHtml($harness->render());
	Assert::count(10, $dom->find('tbody tr')); // Book 1, 10..19 = 11 results, 10 per page
	Assert::contains('1 - 10 of 11', domText($dom->find('tfoot')[0]));
	Assert::true($dom->has('input[name=cancel]'));
});


test('filter form shows stored values, also those not declared by the values class', function () {
	$harness = new Harness(25);
	submitFilter($harness, ['title' => 'Book 1', 'price' => '100', '_submit' => 'Filter']);

	$dom = DomQuery::fromHtml($harness->render());
	Assert::same('Book 1', (string) $dom->find('input[name=title]')[0]['value']);
	Assert::same('100', (string) $dom->find('input[name=price]')[0]['value']);
});


test('cancel removes filter', function () {
	$harness = new Harness(25);
	submitFilter($harness, ['title' => 'Book 2', '_submit' => 'Filter']);
	$harness->render(); // renders form with cancel button
	submitFilter($harness, ['title' => 'Book 2', 'cancel' => 'Cancel']);

	$dom = DomQuery::fromHtml($harness->render());
	Assert::contains('of 25', domText($dom->find('tfoot')[0]));
	Assert::false($dom->has('input[name=cancel]'));
});


test('filter of one datagrid does not affect another one', function () {
	$harness = new Harness(25);
	submitFilter($harness, ['title' => 'Book 1', '_submit' => 'Filter']);

	$dom = DomQuery::fromHtml($harness->render(['two' => 1]));
	$footers = $dom->find('tfoot');
	Assert::contains('of 11', domText($footers[0]));
	Assert::contains('of 25', domText($footers[1]));
});
