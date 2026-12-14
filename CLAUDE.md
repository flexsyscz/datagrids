# CLAUDE.md

Knihovna `flexsyscz/datagrids`: komponenta datagridu pro Nette a Nextras ORM (řazení, stránkování, filtr, výběr řádků) a npm balíček `@flexsyscz/datagrids` s JavaScriptem pro AJAX (Naja).

Společná pravidla knihoven (PHP verze, DressCode, CI, konvence, vydávání) jsou v nadřazeném `../CLAUDE.md`. Tady je jen to, co je specifické pro tento balíček.

## Prostředí

- Závislosti: `nette/application ^3.2.2`, `nette/forms ^3.2`, `flexsyscz/application ^1.0`, `flexsyscz/flash-messages ^2.1`, `flexsyscz/forms ^2.1` (`DynamicValues::toArray()` ve `FilterFormFactory::setDefaults()`), `flexsyscz/localization ^2.0.1`, `nextras/orm ^5.0`. Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2).
- Autoload: `classmap` nad `src/`, protože namespace neodpovídají cestám (`src/Column.php` je `Flexsyscz\Datagrids\Deprecated\Column`, `src/Exceptions/ColumnAlreadyRegistered.php` je `Flexsyscz\Database\Exceptions\…`). Dev: `classmap` nad `tests/fixtures/`.
- npm balíček (`package.json`, verze 2.2.0) obsahuje jen `assets/datagrid.js` (ES modul, závisí na `naja`). Vydává se zvlášť (`npm publish`), jen když se změní assety; verze se drží s minor verzí PHP balíčku.

## Příkazy

```sh
./run-tests.sh           # PHPStan + testy (zatím jen PHP 8.3 a 8.4, viz níže)
./check-cs.sh            # DressCode kontrola
./fix-cs.sh              # DressCode oprava

# testy na jedné verzi PHP
P="$(brew --prefix)/opt/php@8.1/bin/php"
"$P" vendor/bin/tester -p "$P" -C tests
```

## Struktura

- `src/DatagridControl/Datagrid.php`: abstraktní komponenta (dědí `Flexsyscz\Application\UI\Components\Control`, implementuje `Injectable`). Kolekce, stránkování, filtr (`setFilterFormFactory()`, volitelný), výběr řádků (`onSelect`, `keepSelection()`, `flushSelection()`, `setDefaultSelection()`), vlastní toolbar. Stav (filtr, výběr) je v session pod klíčem konkrétní instance datagridu.
- `src/DatagridControl/Handlers.php`: trait se signály `sort`, `toggleRow`, `toggleAllRows`, `clearSelection`, `processSelection` (zpracování výběru jen přes POST).
- `src/DatagridControl/templates/`: Latte šablony rozdělené na části (`content`, `table`, `thead`, `tbody`, `tfoot`), `translations/`: cs_CZ, en_US, sk_SK.
- `src/DatagridControl/Accessory/Forms/Filter/`: abstraktní `FilterFormFactory` a `FilterFormValues` pro formulář filtru.
- `src/Core/`: `Table` (kolekce, sloupce, řazení, formátování řádků a buněk) a `Column` (generické `@template E of IEntity`).
- `src/Column.php` (`Deprecated\Column`) a `src/Exceptions/ColumnAlreadyRegistered.php` (starý namespace `Flexsyscz\Database`, `@deprecated`): zachované kvůli zpětné kompatibilitě, odstranit ve 3.0.
- `assets/datagrid.js`: chování v prohlížeči; v CI se kontroluje syntaxe (`node --check`).
- `tests/`: Nette Tester, soubory `*.phpt` bez `TestCase`. Fixtures v `tests/fixtures/`: `Harness` sestaví presenter, session (`ArraySession`), ORM nad polem (`Book`, `BooksRepository`), překladač a datagrid; `domText()` v `bootstrap.php` normalizuje text z DOM. `TempDir` je `tests/temp/<pid>`, maže se při ukončení procesu.

## CI

- `.github/workflows/tests.yml` (do 2026-12-14 `ci.yml`, vzniklo před vzorem ve `file-system`): testy PHP 8.1–8.4 a 8.1 s `--prefer-lowest`, PHPStan, kontrola syntaxe JS, DressCode. Navíc běží každé pondělí (`schedule`), protože `composer.lock` se neverzuje, a na push jen do `main` a tagů `v*`.

## Odchylky od cílového stavu (zatím neřešené)

- `run-tests.sh` testuje jen PHP 8.3 a 8.4: lokální `vendor` byl nainstalovaný pod 8.3+ (`nette/forms` 3.3 vyžaduje 8.3). Po přeinstalaci pod PHP 8.1 jde vrátit na 8.1–8.4.
- PHPStan běží jen nad `src/` a v CI na PHP 8.4 (cíl: `src/` i `tests/`, PHP 8.1).
- `classmap` místo PSR-4 (viz Prostředí); přechod vyžaduje přesun deprecated tříd, tedy až ve 3.0.
- `package.json` má licenci `ISC`, PHP balíček BSD-3-Clause / GPL.

## Stav projektu

- Aktuální verze je **v2.2.2** (tag na `release/2.2`, vydaná 2026-12-14 přes PR #8), větev `release/2.2`. `branch-alias` `dev-main: 2.2-dev`. Starší řady: `release/1.0`, `release/2.1.1`, `release/2.1.2`.
- Používají ji `framework` (`^2.2.2`, npm `@flexsyscz/datagrids` `v2.2`).
- Změny se dělají ve vlastní větvi a do `main` jdou přes pull request na GitHubu.
