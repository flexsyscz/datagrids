<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Closure;
use Flexsyscz\FileSystem\Directories\AppDirectory;
use Flexsyscz\FileSystem\Directories\DocumentRoot;
use Flexsyscz\Localization\Translations\Configurator;
use Flexsyscz\Localization\Translations\Logger;
use Flexsyscz\Localization\Translations\Repository;
use Flexsyscz\Localization\Translations\Translator;
use Flexsyscz\Localization\Translations\TranslatorNamespaceFactory;
use Latte\Engine;
use Nette\Application\PresenterFactory;
use Nette\Application\Request;
use Nette\Application\Responses\JsonResponse;
use Nette\Application\Responses\TextResponse;
use Nette\Application\Routers\SimpleRouter;
use Nette\Bridges\ApplicationLatte\LatteFactory;
use Nette\Bridges\ApplicationLatte\TemplateFactory;
use Nette\Http;
use Nextras\Orm\Collection\ICollection;


/**
 * Runs TestPresenter (with TestDatagrid component) through real Nette request lifecycle.
 * Session is shared between requests of one harness, so state (filter, selection) persists.
 */
final class Harness
{
	public BooksRepository $books;
	public Http\Session $session;
	public ?TestFilterFormFactory $filterFormFactory;
	private TemplateFactory $templateFactory;
	private PresenterFactory $presenterFactory;
	public ?TestPresenter $presenter = null;

	/** @var Closure(TestDatagrid): void */
	public Closure $setup;


	/**
	 * @param Closure(TestDatagrid, BooksRepository): void|null $setup
	 */
	public function __construct(int $count = 30, ?Closure $setup = null, bool $filter = true)
	{
		$this->books = Orm::createBooks($count);
		$books = $this->books;
		$setup ??= function (TestDatagrid $grid, BooksRepository $books): void {
			$grid->setCollection($books->findAll(), 10)
				->getTable()
				->addColumn('title')
				->addColumn('price');
		};
		$this->setup = fn(TestDatagrid $grid) => $setup($grid, $books);

		$this->filterFormFactory = $filter ? new TestFilterFormFactory(new TestFormFactory()) : null;

		$latteFactory = new class implements LatteFactory {
			public function create(?\Nette\Application\UI\Control $control = null): Engine
			{
				$latte = (new Engine())->setTempDirectory(TempDir);
				$latte->addExtension(new \Nette\Bridges\FormsLatte\FormsExtension());
				$latte->addExtension(new \Nette\Bridges\ApplicationLatte\UIExtension($control));

				return $latte;
			}
		};
		$this->templateFactory = new TemplateFactory($latteFactory);

		$this->presenterFactory = new PresenterFactory();
		$this->presenterFactory->setMapping(['*' => ['Tests\Fixtures', '*', '*Presenter']]);

		$_SESSION = [];
		$this->session = new ArraySession($this->createHttpRequest('GET', []), new Http\Response());
	}


	public function createGrid(): TestDatagrid
	{
		$grid = new TestDatagrid($this->filterFormFactory, $this->setup);
		$grid->injectTranslator($this->createTranslatorFactory());

		return $grid;
	}


	/**
	 * @param array<string, mixed> $params
	 * @param array<string, mixed> $post
	 */
	public function run(array $params = [], string $method = 'GET', array $post = []): \Nette\Application\Response
	{
		TestPresenter::$harness = $this;
		$presenter = new TestPresenter();
		$presenter->autoCanonicalize = false;
		$presenter->injectPrimary(
			$this->createHttpRequest($method, $params, $post),
			new Http\Response(),
			$this->presenterFactory,
			new SimpleRouter(),
			$this->session,
			null,
			$this->templateFactory,
		);
		$this->presenter = $presenter;

		return $presenter->run(new Request('Test', $method, $params + ['action' => 'default'], $post));
	}


	/**
	 * @param array<string, mixed> $params
	 */
	public function render(array $params = []): string
	{
		$response = $this->run($params);
		if (!$response instanceof TextResponse) {
			throw new \LogicException('Expected TextResponse, got ' . get_class($response));
		}

		$source = $response->getSource();
		return $source instanceof \Nette\Application\UI\Template ? $source->renderToString() : (string) $source;
	}


	/**
	 * @param array<string, mixed> $params
	 * @param array<string, mixed> $post
	 * @return mixed
	 */
	public function json(array $params, array $post = [], string $method = 'POST'): mixed
	{
		$response = $this->run($params, $method, $post);
		if (!$response instanceof JsonResponse) {
			throw new \LogicException('Expected JsonResponse, got ' . get_class($response));
		}

		return $response->getPayload();
	}


	/**
	 * Translation repository is per-request service in real application, so create a fresh one for each component.
	 */
	private function createTranslatorFactory(): TranslatorNamespaceFactory
	{
		$configurator = new Configurator(
			new AppDirectory(TempDir, new DocumentRoot(TempDir)),
			Language::English,
		);
		$logger = new Logger($configurator, new NullLogger());
		$repository = new Repository($configurator, $logger);
		return new TranslatorNamespaceFactory($configurator, new Translator($configurator, $repository, $logger), $repository);

	}


	/**
	 * @param array<string, mixed> $params
	 * @param array<string, mixed> $post
	 */
	private function createHttpRequest(string $method, array $params, array $post = []): Http\Request
	{
		return new Http\Request(
			new Http\UrlScript('http://localhost/index.php?' . http_build_query($params), '/index.php'),
			$post,
			[],
			[Http\Helpers::StrictCookieName => '1'],
			['sec-fetch-site' => 'same-origin'],
			$method,
		);
	}
}
