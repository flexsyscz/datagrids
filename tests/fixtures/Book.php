<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nextras\Orm\Entity\Entity;


/**
 * @property int $id {primary}
 * @property string $title
 * @property int $price
 */
final class Book extends Entity
{
}
