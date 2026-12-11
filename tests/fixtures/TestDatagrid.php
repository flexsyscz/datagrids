<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Closure;
use Flexsyscz\Datagrids\DatagridControl\Datagrid;
use Nextras\Orm\Collection\ICollection;
use Nextras\Orm\Collection\Expression\LikeExpression;


/**
 * @extends Datagrid<Book>
 */
final class TestDatagrid extends Datagrid
{
	/**
	 * @param Closure(TestDatagrid): void $setup
	 */
	public function __construct(?TestFilterFormFactory $filterFormFactory, Closure $setup)
	{
		$this->onAnchor[] = function () use ($filterFormFactory, $setup): void {
			if ($filterFormFactory !== null) {
				$this->setFilterFormFactory($filterFormFactory)
					->onFilter[] = [$this, 'processFilter'];
			}

			$setup($this);
		};
	}


	/**
	 * @param ICollection<Book> $collection
	 * @return ICollection<Book>
	 */
	public function processFilter(ICollection $collection, TestFilterFormValues $values): ICollection
	{
		return $values->title
			? $collection->findBy(['title~' => LikeExpression::contains($values->title)])
			: $collection;
	}
}
