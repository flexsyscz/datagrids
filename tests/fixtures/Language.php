<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Flexsyscz\Localization\Translations\SupportedLanguages;


enum Language: string implements SupportedLanguages
{
	case English = 'en_US';
	case Czech = 'cs_CZ';


	public function getShortCode(): string
	{
		return substr($this->value, 0, 2);
	}


	public function getDescription(): string
	{
		return $this->name;
	}
}
