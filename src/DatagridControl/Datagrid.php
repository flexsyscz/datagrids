<?php

declare(strict_types = 1);

namespace Flexsyscz\Datagrids\DatagridControl;

use Flexsyscz\Application\DI\Injectable;
use Flexsyscz\Datagrids\Core\Table;
use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormFactory;
use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormValues;
use Flexsyscz\FlashMessages\FlashMessages;
use Flexsyscz\Localization\Exceptions\InvalidNamespaceException;
use Flexsyscz\Localization\Translations\TranslatedComponent;
use Latte\Essential\TranslatorExtension;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Control;
use Nette\Application\UI\Form;
use Nette\Application\UI\Template;
use Nette\Bridges\ApplicationLatte;
use Nette\Http\SessionSection;
use Nette\InvalidStateException;
use Nette\Utils\Callback;
use Nette\Utils\Html;
use Nette\Utils\Paginator;
use Nextras\Orm\Collection\ICollection;
use Nextras\Orm\Entity\IEntity;


/**
 * @template E of IEntity
 */
abstract class Datagrid extends Control implements Injectable
{
	use TranslatedComponent;
	use FlashMessages;
	use Handlers;

	/** @var Table<E> */
	private Table $table;

	/** @var ICollection<E> collection without filter applied */
	private ICollection $fullCollection;
	private Paginator $paginator;
	private ?FilterFormFactory $filterFormFactory = null;
	private ?SessionSection $filterStorage = null;

	protected static string $namespace = 'datagrid';

	protected static string $filterStoragePrefix = 'filterStorage';
	protected static string $selectionStoragePrefix = 'selectionStorage';

	/** @var array<callable(ICollection<E>, FilterFormValues): ICollection<E>> */
	public array $onFilter = [];

	/** @var array<callable(array<E>): void> */
	public array $onSelect = [];

	private ?Html $customToolbar = null;
	private bool $customToolbarMarginEndAuto = false;
	private bool $showCounter = false;

	/** @var int[]|string[] */
	private array $defaultSelection = [];
	private bool $keepSelection = false;

	#[Persistent]
	public int $page = 1;

	#[Persistent]
	public ?int $itemsPerPage = null;

	#[Persistent]
	public ?string $sortBy = null;

	#[Persistent]
	public string $order = ICollection::ASC;

	/** displays only selected rows, regardless of the filter */
	#[Persistent]
	public bool $selectedOnly = false;


	/**
	 * Session section is unique per presenter class and component path,
	 * so multiple datagrids on one page do not share filter or selection.
	 */
	protected function getSession(string $prefix): SessionSection
	{
		$presenter = $this->getPresenter();
		return $presenter->getSession(sprintf('%s-%s-%s', $prefix, get_class($presenter), $this->getUniqueId()));
	}


	public function loadState(array $params): void
	{
		parent::loadState($params);

		if (!in_array($this->order, [ICollection::ASC, ICollection::DESC], true)) {
			$this->order = ICollection::ASC;
		}

		if ($this->page < 1) {
			$this->page = 1;
		}
	}


	protected function getFilterStorage(): SessionSection
	{
		return $this->filterStorage ??= $this->getSession(self::$filterStoragePrefix);
	}


	/**
	 * @param ICollection<E> $collection
	 * @return Datagrid<E>
	 */
	public function setCollection(ICollection $collection, int $itemsPerPage = 100): self
	{
		$this->fullCollection = $collection;
		$collection = $this->createVisibleCollection();

		// accept only offered presets, anything else (e.g. ?itemsPerPage=1000000) falls back to default
		if ($this->itemsPerPage !== null
			&& $this->itemsPerPage !== $itemsPerPage
			&& !in_array($this->itemsPerPage, Table::ItemsPerPagePresets, true)
		) {
			$this->itemsPerPage = null;
		}

		$this->paginator = (new Paginator())
			->setItemsPerPage($this->itemsPerPage ?? $itemsPerPage)
			->setItemCount($collection->countStored())
			->setPage($this->page);

		$this->table = new Table($collection, $this->paginator);
		return $this;
	}


	/**
	 * @return ICollection<E>
	 */
	private function createVisibleCollection(): ICollection
	{
		if ($this->selectedOnly) {
			return $this->findSelected($this->fullCollection);
		}

		$collection = $this->fullCollection;
		$values = $this->filterFormFactory !== null ? $this->getFilterStorage()->get('values') : null;
		if ($values instanceof FilterFormValues) {
			foreach ($this->onFilter as $callback) {
				/** @var ICollection<E> $collection */
				$collection = Callback::check($callback)($collection, $values);
			}
		}

		return $collection;
	}


	private function leaveSelectedOnly(): void
	{
		if ($this->selectedOnly) {
			$this->selectedOnly = false;
			$this->page = 1;

			$collection = $this->createVisibleCollection();
			$this->table->setCollection($collection);
			$this->paginator->setItemCount($collection->countStored())
				->setPage(1);
		}
	}


	/**
	 * @return array<int|string> keyed by id
	 */
	private function getSelectedIds(): array
	{
		$ids = $this->getSession(self::$selectionStoragePrefix)->get('ids');
		if (!is_array($ids)) { // not initialized yet, empty array means user deselected everything
			return $this->defaultSelection;
		}

		return array_filter($ids, fn($id) => is_int($id) || is_string($id));
	}


	/**
	 * @param array<int|string> $ids keyed by id
	 */
	private function setSelectedIds(array $ids): void
	{
		$this->getSession(self::$selectionStoragePrefix)->set('ids', $ids);
	}


	/**
	 * @param ICollection<E> $collection
	 * @return ICollection<E>
	 */
	private function findSelected(ICollection $collection): ICollection
	{
		return $collection->findBy(['id' => array_values($this->getSelectedIds())]);
	}


	/**
	 * Ids of rows that no longer exist are not counted.
	 *
	 * @param ICollection<E> $collection
	 */
	private function countSelected(ICollection $collection): int
	{
		return $this->getSelectedIds() !== [] ? $this->findSelected($collection)->countStored() : 0;
	}


	/**
	 * Turns the filter on, datagrid without the factory has no filter.
	 *
	 * @param FilterFormFactory $filterFormFactory
	 * @return Datagrid<E>
	 */
	public function setFilterFormFactory(FilterFormFactory $filterFormFactory): self
	{
		$this->filterFormFactory = $filterFormFactory;

		return $this;
	}

	/**
	 * @return Table<E>
	 */
	public function getTable(): Table
	{
		return $this->table;
	}


	protected function createComponentFilterForm(): Form
	{
		if ($this->filterFormFactory === null) {
			throw new InvalidStateException(sprintf('Filter form factory is not set, call %s::setFilterFormFactory() first.', static::class));
		}

		return $this->filterFormFactory->create($this->getFilterStorage(), function() {
			$this->redirect('this', ['page' => 1, 'selectedOnly' => false]);
		});
	}


	protected function createTemplate(?string $class = null): Template
	{
		$template = parent::createTemplate($class);
		$template->setFile(__DIR__ . '/templates/datagrid.latte');
		if ($template instanceof ApplicationLatte\Template) {
			if (!$this->translatorNamespace->repository->has(self::$namespace)) {
				try {
					$this->translatorNamespace->repository->add(__DIR__ . '/translations', self::$namespace);
				} catch (InvalidNamespaceException $e) {
					$this->flashError($e->getMessage());
				}
			}

			$template->setTranslator($this->translatorNamespace);
			$template->getLatte()->addExtension(new ApplicationLatte\UIExtension($this))
				->addExtension(new TranslatorExtension(
					$this->translatorNamespace->translate(...)
				));
		}

		return $template;
	}


	public function flushSelection(): void
	{
		$this->selectedOnly = false;
		$this->getSession(self::$selectionStoragePrefix)->remove();
	}


	/**
	 * Call it in onSelect callback to prevent the selection from being cleared, e.g. when processing fails.
	 */
	public function keepSelection(): void
	{
		$this->keepSelection = true;
	}


	/**
	 * @param int[]|string[] $ids
	 * @return Datagrid<E>
	 */
	public function setDefaultSelection(array $ids): self
	{
		// selection storage is keyed by id
		$this->defaultSelection = $ids === [] ? [] : array_combine($ids, $ids);

		return $this;
	}


	/**
	 * @param Html|null $customToolbar
	 * @param bool $marginEndAuto
	 * @return Datagrid<E>
	 */
	public function setCustomToolbar(?Html $customToolbar, bool $marginEndAuto = false): self
	{
		$this->customToolbar = $customToolbar;
		$this->customToolbarMarginEndAuto = $marginEndAuto;

		return $this;
	}


	public function hasCustomToolbar(): bool
	{
		return $this->customToolbar !== null;
	}


	/**
	 * @param bool $show
	 * @return Datagrid<E>
	 */
	public function showCounter(bool $show = true): self
	{
		$this->showCounter = $show;

		return $this;
	}


	/**
	 * @return array<int>
	 */
	private function getPagesRange(): array
	{
		$range = 3;
		$total = (int) $this->paginator->getPageCount();
		$current = $this->paginator->getPage();

		if ($total <= ($range * 2)) {
			return range(1, $total);
		}

		$start = $current - $range;
		$end = $current + $range;

		if ($start < 1) {
			$end += (1 - $start);
			$start = 1;
		}

		if ($end > $total) {
			$start -= ($end - $total);
			$end = $total;
		}

		if ($start < 1) {
			$start = 1;
		}

		return range($start, $end);
	}


	public function render(): void
	{
		$template = $this->createTemplate(DatagridTemplate::class);

		$selectable = count($this->onSelect) > 0;
		if (!$selectable) {
			$this->leaveSelectedOnly();
		}

		// has to be counted before sorting, which may change the collection
		$selectedCount = $selectable ? $this->countSelected($this->fullCollection) : 0;
		$visibleSelectedCount = $selectable && $this->table->getCollection() !== $this->fullCollection
			? $this->countSelected($this->table->getCollection())
			: $selectedCount;

		if ($this->sortBy !== null && !$this->table->isSortable($this->sortBy)) {
			$this->sortBy = null;
		}

		if ($this->sortBy !== null) {
			$this->table->sort($this->sortBy, $this->order);
		}

		$template->namespace = self::$namespace;
		$template->datagridId = $this->getUniqueId();
		$template->table = $this->table;
		$template->paginator = $this->paginator;
		$template->sortBy = $this->sortBy;
		$template->order = $this->order;
		$template->selectable = $selectable;
		$template->selectedOnly = $this->selectedOnly;
		$template->selectedCount = $selectedCount;
		$template->hiddenSelectedCount = $selectedCount - $visibleSelectedCount;
		$template->allSelected = $visibleSelectedCount > 0 && $visibleSelectedCount === $this->paginator->getItemCount();
		$template->filterable = $this->filterFormFactory !== null;
		$template->customToolbar = $this->customToolbar;
		$template->customToolbarMarginEndAuto = $this->customToolbarMarginEndAuto;
		$template->showCounter = $this->showCounter;

		$template->selectedRows = $this->getSelectedIds();
		$this->setSelectedIds($template->selectedRows);

		$template->pagesRange = $this->getPagesRange();

		$template->render();
	}
}
