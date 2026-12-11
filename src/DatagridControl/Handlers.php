<?php

declare(strict_types = 1);

namespace Flexsyscz\Datagrids\DatagridControl;

use Nette\Application\AbortException;
use Nette\Application\Attributes\Requires;
use Nette\InvalidArgumentException;
use Nette\Utils\Callback;
use Nextras\Orm\Collection\ICollection;
use Nextras\Orm\Entity\IEntity;


trait Handlers
{
	public function handleSort(string $by): void
	{
		// new column always starts ascending, same column toggles direction
		$this->order = $this->sortBy === $by && $this->order === ICollection::ASC
			? ICollection::DESC
			: ICollection::ASC;
		$this->sortBy = $by;
	}


	#[Requires(methods: 'POST')]
	public function handleToggleRow(int|string $id): void
	{
		$selected = false;
		if (is_string($id) && preg_match('#^[1-9]\d{0,17}$#D', $id)) {
			$id = (int) $id; // signal parameters arrive as strings
		}

		// row does not have to be visible, e.g. it has just been deselected while only selected rows are displayed
		$entity = $this->fullCollection->getById($id);
		if ($entity instanceof IEntity) {
			$selected = $this->getPresenter()->getHttpRequest()->getPost('state') === 'true';

			$ids = $this->getSelectedIds();
			if ($selected) {
				$ids[$id] = $id;
			} else {
				unset($ids[$id]);
			}

			$this->setSelectedIds($ids);
		}

		$this->getPresenter()->sendJson([
			'selected' => $selected,
			'total' => $this->countSelected($this->fullCollection),
		]);
	}


	/**
	 * Selects or deselects all rows matching the filter, the others are left untouched.
	 */
	#[Requires(methods: 'POST')]
	public function handleToggleAllRows(): void
	{
		$state = $this->getPresenter()->getHttpRequest()->getPost('state') === 'true';

		$ids = $this->getSelectedIds();
		$count = 0;
		foreach ($this->getTable()->getCollection()->fetchPairs(null, 'id') as $id) {
			if (!is_int($id) && !is_string($id)) {
				continue;
			}

			if ($state) {
				$ids[$id] = $id;
				$count++;
			} else {
				unset($ids[$id]);
			}
		}

		$this->setSelectedIds($ids);

		$this->getPresenter()->sendJson([
			'count' => $count, // JS package < 2.2 (de)selects displayed rows according to it
			'total' => $this->countSelected($this->fullCollection),
		]);
	}


	public function handleClearSelection(): void
	{
		$this->setSelectedIds([]);
		$this->redirect('this', ['page' => 1, 'selectedOnly' => false]);
	}


	/**
	 * Passes all selected rows to callbacks, including those hidden by the filter. Then the selection is cleared.
	 */
	public function handleProcessSelection(): void
	{
		$rows = $this->getSelectedIds() !== []
			? $this->findSelected($this->fullCollection)->fetchAll()
			: [];

		$this->leaveSelectedOnly();
		$this->keepSelection = false;

		try {
			foreach ($this->onSelect as $callback) {
				try {
					$callback = Callback::check($callback);
					call_user_func($callback, $rows);
				} catch (InvalidArgumentException $e) {
					$this->keepSelection = true;
					$this->flashError($e->getMessage());
				}
			}
		} catch (AbortException $e) { // redirect is not a failure
			$this->clearProcessedSelection();
			throw $e;
		}

		$this->clearProcessedSelection();
	}


	private function clearProcessedSelection(): void
	{
		if (!$this->keepSelection) {
			$this->flushSelection();
		}
	}
}
