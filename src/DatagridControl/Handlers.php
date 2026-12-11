<?php

declare(strict_types = 1);

namespace Flexsyscz\Datagrids\DatagridControl;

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

		$entity = $this->getTable()->getCollection()->getById($id);
		if ($entity instanceof IEntity) {
			$presenter = $this->getPresenter();
			$state = $presenter->getHttpRequest()->getPost('state') === 'true';

			$selectionStorage = $this->getSession(self::$selectionStoragePrefix);
			$ids = $selectionStorage->get('ids');
			if (!is_array($ids)) {
				$ids = [];
			}

			if ($state) {
				$ids[$id] = $id;
				$selected = true;
			} else {
				unset($ids[$id]);
			}

			$selectionStorage->set('ids', $ids);
		}

		$this->getPresenter()->sendJson([
			'selected' => $selected,
		]);
	}


	#[Requires(methods: 'POST')]
	public function handleToggleAllRows(): void
	{
		$presenter = $this->getPresenter();
		$state = $presenter->getHttpRequest()->getPost('state') === 'true';

		$selectionStorage = $this->getSession(self::$selectionStoragePrefix);
		if ($state) {
			$ids = $this->getTable()->getCollection()->fetchPairs('id', 'id');
		} else {
			$ids = [];
		}

		$selectionStorage->set('ids', $ids);

		$this->getPresenter()->sendJson([
			'count' => count($ids),
		]);
	}


	public function handleProcessSelection(): void
	{
		$session = $this->getSession(self::$selectionStoragePrefix);
		$ids = $session->get('ids');
		$ids = is_array($ids) ? array_values($ids) : [];
		$rows = $ids !== []
			? $this->getTable()->getCollection()->findBy(['id' => $ids])->fetchAll()
			: [];

		foreach ($this->onSelect as $callback) {
			try {
				$callback = Callback::check($callback);
				call_user_func($callback, $rows);
			} catch (InvalidArgumentException $e) {
				$this->flashError($e->getMessage());
			}
		}
	}
}
