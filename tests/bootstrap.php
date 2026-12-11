<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Tester\Environment::setup();
Tester\Environment::setupFunctions();

define('TempDir', __DIR__ . '/temp/' . getmypid());
Nette\Utils\FileSystem::createDir(TempDir);
register_shutdown_function(fn() => Nette\Utils\FileSystem::delete(TempDir));


/**
 * Text content of a DOM node with normalized whitespace.
 */
function domText(SimpleXMLElement $node): string
{
	$text = html_entity_decode(strip_tags((string) $node->asXML()), ENT_QUOTES | ENT_HTML5);
	return trim((string) preg_replace('#\s+#u', ' ', $text));
}
