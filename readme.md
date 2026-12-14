Flexsys Datagrids
=================

[![Tests](https://github.com/flexsyscz/datagrids/actions/workflows/tests.yml/badge.svg)](https://github.com/flexsyscz/datagrids/actions/workflows/tests.yml)

Datagrid component for [Nette](https://nette.org) and [Nextras ORM](https://nextras.org/orm): sorting, paging, filtering and row selection.

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Columns](#columns)
- [Filter](#filter)
- [Row selection](#row-selection)
- [Appearance](#appearance)
- [Development](#development)

See [CHANGELOG](CHANGELOG.md) for the list of changes.


Requirements
------------

- PHP 8.1 - 8.4
- Nextras ORM 5, entities must have a property named `id`
- [Bootstrap 5](https://getbootstrap.com) including its JavaScript, and [Bootstrap Icons](https://icons.getbootstrap.com)


Installation
------------

```shell
composer require flexsyscz/datagrids
npm install @flexsyscz/datagrids
```

Initialize the JavaScript part. It handles row selection:

```js
import naja from 'naja/dist/Naja'
import datagrid from '@flexsyscz/datagrids'

naja.initialize()
datagrid()
```

Call `datagrid()` again whenever a datagrid is redrawn by AJAX. Datagrids that are already initialized are skipped.

The datagrid is translated by [flexsyscz/localization](https://github.com/flexsyscz/localization), so its services have to be registered. Let the DI container inject the translator into components:

```neon
decorator:
	Flexsyscz\Application\DI\Injectable:
		inject: true
```


Quick start
-----------

### 1. Datagrid

```php
use Flexsyscz\Datagrids\DatagridControl\Datagrid;

/**
 * @extends Datagrid<Customer>
 */
final class CustomersDatagrid extends Datagrid
{
	public function __construct(CustomersFacade $customersFacade)
	{
		$this->onAnchor[] = function () use ($customersFacade): void {
			$this->setCollection($customersFacade->findAll(), itemsPerPage: 50)
				->getTable()
					->addColumn('name')
					->addColumn('email');
		};
	}
}
```

Two things to keep in mind:

- Configure the datagrid in `onAnchor`. It needs the presenter, which is not available in the constructor yet.
- If you use a [filter](#filter), call `setFilterFormFactory()` and register `onFilter` **before** `setCollection()`, otherwise the filter is not applied.

### 2. Column labels

Labels are translated. Put the dictionaries into the `translations` directory next to the datagrid class, e.g. `translations/en_US.neon`:

```neon
columns:
	name: Name
	email: E-mail
```

The datagrid's own texts are available in Czech, English and Slovak.

### 3. Presenter

```php
interface CustomersDatagridFactory
{
	function create(): CustomersDatagrid;
}
```

```php
protected function createComponentCustomersDatagrid(): CustomersDatagrid
{
	return $this->customersDatagridFactory->create();
}
```

```latte
{control customersDatagrid}
```


Columns
-------

A column displays the entity property of the same name. Columns are added by `addColumn()`:

| Parameter | Meaning |
|---|---|
| `name` | name of the entity property |
| `virtual` | the column has no matching property, its content is created by the renderer |
| `renderer` | changes the content of the cell |
| `sorter` | changes the way the column is sorted |
| `label` | heading of the column, see below |
| `sortable` | `false` turns sorting by the column off |

```php
$table = $this->getTable();

// renderer gets the value and the entity
$table->addColumn('price', renderer: fn(int $price, Product $product) => $price . ' ' . $product->currency);

// renderer of a virtual column gets the entity only
$table->addColumn('actions', virtual: true, renderer: fn(Product $product) => Html::el('a')
	->href($this->link('edit!', $product->id))
	->setText('Edit'));

// sorter gets the collection and the direction
$table->addColumn('category', virtual: true,
	renderer: fn(Product $product) => $product->category->name,
	sorter: fn(ICollection $collection, string $order) => $collection->orderBy('category->name', $order));
```

Strings returned by a renderer are escaped. Return `Nette\Utils\Html` to output HTML.

All columns are sortable except virtual columns without a sorter and columns with `sortable: false`.

The heading is a [translation](#2-column-labels) of `columns.<name>`. Use `label` to replace it. It is displayed as it is, without translation:

```php
$table->addColumn('note', label: 'My note', sortable: false);
$table->addColumn('email', label: $this->translate('contact.email')); // your own translation key
$table->addColumn('actions', virtual: true, label: '', renderer: $renderer); // no heading
```


Filter
------

The filter is optional. Values of the filter are stored in the session, separately for each datagrid. They are described by a class:

```php
use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormValues;

final class CustomersFilterFormValues extends FilterFormValues
{
	public function __construct(
		public ?string $name = null,
	) {
	}
}
```

The form is created by a factory. Buttons are added by its parent:

```php
use Flexsyscz\Application\DI\Injectable;
use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormFactory;
use Flexsyscz\Localization\Translations\TranslatedComponent;
use Nette\Application\UI\Form;
use Nette\Http\SessionSection;

final class CustomersFilterFormFactory extends FilterFormFactory implements Injectable
{
	use TranslatedComponent;

	public function create(SessionSection $filterStorage, callable $callback): Form
	{
		$form = parent::create($filterStorage, $callback);
		$form->setTranslator($this->translatorNamespace);
		$form->addText('name');

		$this->setDefaults($form); // call it after all the inputs are added
		return $form;
	}


	public function onSuccess(Form $form, CustomersFilterFormValues $values): void
	{
		$this->saveValues($values);
		call_user_func($this->callback);
	}
}
```

Then turn the filter on in the datagrid:

```php
public function __construct(CustomersFacade $customersFacade, CustomersFilterFormFactory $filterFormFactory)
{
	$this->onAnchor[] = function () use ($customersFacade, $filterFormFactory): void {
		$this->setFilterFormFactory($filterFormFactory);
		$this->onFilter[] = $this->processFilter(...);

		$this->setCollection($customersFacade->findAll())
			->getTable()
				->addColumn('name');
	};
}


/**
 * @param ICollection<Customer> $collection
 * @return ICollection<Customer>
 */
private function processFilter(ICollection $collection, CustomersFilterFormValues $values): ICollection
{
	if ($values->name) {
		$collection = $collection->findBy(['name~' => LikeExpression::contains($values->name)]);
	}

	return $collection;
}
```

- An input is displayed under the column **of the same name**. Inputs without a matching column are not displayed.
- `TranslatedComponent` requires the `translations` directory next to the factory class as well.
- The constructor requires `Flexsyscz\Forms\FormFactory`. It is abstract, so your application has to provide an implementation.


Row selection
-------------

Selection is turned on by registering an `onSelect` callback. It gets the selected entities after the user clicks the *Process selection* button:

```php
$this->onSelect[] = function (array $customers): void {
	// ...
	$this->redirect('this');
};
```

Users can select rows step by step using different filters and process all of them at once:

- The callback gets **all the selected rows**, even those hidden by the current filter. Users are notified about hidden rows.
- *Show selected only* displays all the selected rows together, *Clear selection* deselects them.
- The checkbox in the heading selects or deselects only rows matching the filter.

The selection is stored in the session, separately for each datagrid. It is cleared after processing, unless the callback throws an exception. Call `keepSelection()` if you handle the failure yourself:

```php
$this->onSelect[] = function (array $customers): void {
	try {
		// ...
	} catch (DriverException $e) {
		$this->keepSelection();
	}

	$this->redirect('this');
};
```

- `setDefaultSelection([1, 2, 3])` selects rows by their id until the user changes the selection. Call it before `setCollection()`.
- `flushSelection()` forgets the selection, so the default one is used again.


Appearance
----------

```php
$this->showCounter(); // row numbers

$this->setCustomToolbar(Html::el('a')->href('...')->setText('Add customer'));

$this->getTable()
	// CSS classes of a row
	->addRowFormatter(fn(Customer $customer) => $customer->active ? '' : 'text-muted')
	// CSS classes of a cell
	->addCellFormatter(fn(string $column, Customer $customer) => $column === 'price' ? 'text-end' : '');
```


Development
-----------

```shell
composer update
composer tester
composer phpstan
```

Use PHP 8.4 or older, see [Requirements](#requirements).

Coding standard is checked by [DressCode](https://dresscode.run) with the Nette preset (`dresscode.neon`).
It runs on PHP 8.4+ in its own environment and reads the target PHP version from `composer.json`:

```shell
composer create-project dresscode/dresscode temp/dresscode --no-dev
php temp/dresscode/bin/dresscode check   # or fix
```
