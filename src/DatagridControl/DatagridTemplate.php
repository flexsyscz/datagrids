<?php
declare(strict_types=1);

namespace Flexsyscz\Datagrids\DatagridControl;

use Flexsyscz\Datagrids\Core\Table;
use Flexsyscz\FlashMessages\FlashMessage;
use Nette\Bridges\ApplicationLatte\Template;
use Nette\Utils\Html;
use Nette\Utils\Paginator;
use Nextras\Orm\Entity\IEntity;
use stdClass;


final class DatagridTemplate extends Template
{
	/** @var FlashMessage[]|stdClass[] */
	public array $flashes = [];

	public string $namespace;
	public string $datagridId;

	/** @var Table<covariant IEntity> */
	public Table $table;
	public Paginator $paginator;
	public ?string $sortBy;
	public string $order;
	public ?bool $selectable;
	public bool $filterable;
	public bool $selectedOnly;
	public bool $allSelected;
	public int $selectedCount;
	public int $hiddenSelectedCount;

	/** @var array<int|string> */
	public array $selectedRows;
	public ?Html $customToolbar;
	public bool $customToolbarMarginEndAuto;
	public bool $showCounter;

	/** @var array<int> */
	public array $pagesRange;
}
