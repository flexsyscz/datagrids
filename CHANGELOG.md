Changelog
=========

2.2.2 (2026-12-14)
------------------

**Upgrade notes**

- Requires `flexsyscz/forms` 2.1, see its [upgrade notes](https://github.com/flexsyscz/forms/blob/main/CHANGELOG.md).

**Fixed**

- The filter form shows the stored values of controls that the filter values class does not declare. Previously only declared properties were restored, values stored through `DynamicValues` were lost after the filter was applied.


2.2.1 (2026-12-14)
------------------

**Upgrade notes**

- Requires `flexsyscz/flash-messages` 2.1, see its [upgrade notes](https://github.com/flexsyscz/flash-messages/blob/main/CHANGELOG.md).
  Flash messages of the datagrid are escaped in the template now, they are never printed as HTML.

**Changed**

- `flexsyscz/flash-messages` is a direct dependency, previously it was installed only through `flexsyscz/application`.
- Coding standard switched to DressCode, the code is only reformatted.
- Added the license file and `.gitattributes` keeping development files out of the dist package.


2.2 (2026-12-11)
----------------

**Upgrade notes**

- Update the npm package `@flexsyscz/datagrids` to 2.2.0 too.
- `onSelect` callbacks get all the selected rows, including those hidden by the filter. Previously only rows matching the filter were passed.
- The selection is cleared after processing. Call `keepSelection()` in the callback to keep it.

**Added**

- Rows can be selected step by step using different filters. Added a notice about selected rows hidden by the filter and buttons *Show selected only* and *Clear selection*.
- Filter is optional. Datagrid without `setFilterFormFactory()` has no filter form, in previous versions it caused an error.
- `addColumn()` has new parameters `label` and `sortable`.
- Added documentation and continuous integration.

**Changed**

- The checkbox in the heading selects or deselects only rows matching the filter, it does not replace the whole selection.
- Raised minimal versions of dependencies to those that really work: `nette/application` 3.2.2, `flexsyscz/forms` 2.0.1 and `flexsyscz/localization` 2.0.1. With `nette/application` 3.2.0 and 3.2.1, version 2.1.1 did not enforce POST for row selection.


2.1.2 (2026-12-11)
------------------

- Font Awesome icons replaced with Bootstrap Icons. **Your application has to load Bootstrap Icons**, otherwise the icons are not displayed.


2.1.1 (2026-12-11)
------------------

**Upgrade notes**

- PHP is limited to 8.1 - 8.4.
- Filter and selection are stored under a new session key, so users lose the stored ones once.
- Update the npm package `@flexsyscz/datagrids` to 2.1.1 too.
- `flushSelection()` clears the selection of its own datagrid only. Calling it on another datagrid of the same presenter does not work any more.

**Fixed**

- Paging: range of results on the last page, disabled *next* button, row numbers continue across pages, `colspan`.
- Empty datagrid displays a message.
- Sorting by a new column always starts ascending.
- Virtual columns without a sorter are not sortable, they caused an error.
- `setDefaultSelection()` selects the right rows and is not restored after the user deselects all of them.
- Multiple datagrids in one presenter do not share filter and selection.
- Submitting the filter returns to the first page.
- Processing an empty selection.
- Exceptions thrown by renderers and sorters are not swallowed.

**Changed**

- Row selection signals require POST.
- Invalid values of `order`, `sortBy`, `page` and `itemsPerPage` in URL are ignored.
- HTML id of the datagrid is the same on each request.

**Deprecated**

- `Flexsyscz\Database\Exceptions\ColumnAlreadyRegistered`, use `Flexsyscz\Datagrids\Exceptions\ColumnAlreadyRegistered`.


Older versions
--------------

See [commits](https://github.com/flexsyscz/datagrids/commits/v2.1).
