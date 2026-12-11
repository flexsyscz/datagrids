<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Flexsyscz\Forms\FormFactory;
use Nette\Application\UI\Form;


final class TestFormFactory extends FormFactory
{
	public function onRender(Form $form): void
	{
	}
}
