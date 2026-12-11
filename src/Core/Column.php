<?php

declare(strict_types=1);

namespace Flexsyscz\Datagrids\Core;

use Nextras\Orm\Collection\ICollection;
use Nextras\Orm\Entity\IEntity;
use Stringable;


/**
 * @template E of IEntity
 */
class Column
{
	/** @var callable|null */
	private $renderer = null;

	/** @var callable|null */
	private $sorter = null;

	private bool $sortable = true;
	private string|Stringable|null $label = null;


	public function __construct(
		private readonly string $name,
		private readonly bool $virtual,
	)
	{}


	public function getName() : string
	{
		return $this->name;
	}


	public function isVirtual() : bool
	{
		return $this->virtual;
	}


	/**
	 * Column can be sorted when it maps to an entity property or has custom sorter, unless sorting is turned off.
	 */
	public function isSortable(): bool
	{
		return $this->sortable && (!$this->virtual || $this->sorter !== null);
	}


	/**
	 * @return Column<E>
	 */
	public function setSortable(bool $sortable): self
	{
		$this->sortable = $sortable;
		return $this;
	}


	/**
	 * Label is displayed as it is, without translation. Null means translation of 'columns.<name>'.
	 *
	 * @return Column<E>
	 */
	public function setLabel(string|Stringable|null $label): self
	{
		$this->label = $label;
		return $this;
	}


	public function getLabel(): string|Stringable|null
	{
		return $this->label;
	}


	/**
	 * @param callable $renderer
	 * @return Column<E>
	 */
	public function setRenderer(callable $renderer): self
	{
		$this->renderer = $renderer;
		return $this;
	}


	public function render(IEntity $row, mixed $value = null): mixed
	{
		if ($this->renderer === null) {
			return $this->virtual ? null : $value;
		}

		return $this->virtual
			? ($this->renderer)($row)
			: ($this->renderer)($value, $row);
	}


	/**
	 * @param callable $sorter
	 * @return Column<E>
	 */
	public function setSorter(callable $sorter): self
	{
		$this->sorter = $sorter;
		return $this;
	}


	/**
	 * @param ICollection<E> $collection
	 * @param string $order
	 * @return ICollection<E>
	 */
	public function sort(ICollection $collection, string $order = ICollection::ASC): ICollection
	{
		if ($this->sorter !== null) {
			$result = ($this->sorter)($collection->resetOrderBy(), $order);
			if ($result instanceof ICollection) {
				return $result;
			}
		}

		if ($this->virtual) {
			return $collection;
		}

		return $collection->resetOrderBy()->orderBy($this->getName(), $order);
	}
}
