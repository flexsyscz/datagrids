<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Nette\Application\UI\Presenter;


final class TestPresenter extends Presenter
{
	public static Harness $harness;


	protected function startup(): void
	{
		parent::startup();
		$this->setLayout(false);
	}


	/**
	 * @return array<string>
	 */
	public function formatTemplateFiles(): array
	{
		return [__DIR__ . '/templates/Test/default.latte'];
	}


	protected function createComponentGrid(): TestDatagrid
	{
		return self::$harness->createGrid();
	}


	protected function createComponentGrid2(): TestDatagrid
	{
		return self::$harness->createGrid();
	}
}
