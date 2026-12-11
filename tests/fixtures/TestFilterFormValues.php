<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormValues;


class TestFilterFormValues extends FilterFormValues
{
	public function __construct(
		public ?string $title = null,
	) {
	}
}
