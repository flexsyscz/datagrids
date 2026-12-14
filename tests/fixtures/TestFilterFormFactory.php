<?php declare(strict_types=1);

namespace Tests\Fixtures;

use Flexsyscz\Datagrids\DatagridControl\Accessory\Forms\Filter\FilterFormFactory;
use Nette\Application\UI\Form;
use Nette\Http\SessionSection;


final class TestFilterFormFactory extends FilterFormFactory
{
	public function create(SessionSection $filterStorage, callable $callback): Form
	{
		$form = parent::create($filterStorage, $callback);
		$form->addText('title');
		$form->addText('price'); // not declared by TestFilterFormValues, a dynamic value
		$this->setDefaults($form);

		return $form;
	}


	public function onSuccess(Form $form, TestFilterFormValues $values): void
	{
		$this->saveValues($values);
		call_user_func($this->callback);
	}
}
