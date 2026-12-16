# Doc Finder

**Ajax powered search and replace for the Evolution CMS manager.**

![Version](https://img.shields.io/badge/version-1.9-blue)
![Evolution CMS](https://img.shields.io/badge/Evolution%20CMS-1.4.x%20%7C%203.x-orange)
![PHP](https://img.shields.io/badge/PHP-7.x%20%7C%208.x-777bb4)
![License](https://img.shields.io/badge/license-GPL-green)

At some point big EVO sites are difficult to handle with the document tree in the manager. Or you just want to check all the documents of your site containing a specific text?

Doc Finder offers a fast Ajax powered search and replace for the manager, with neatly arranged results and one click edit.

---

## Features

- **Search everywhere**: documents and template variable values, templates, TVs, chunks, snippets, plugins and modules
- **Replace** text in all the results with one click (with confirmation)
- **Logical operators**: `AND`, `OR`, `NOT`, plus `ALL` to list every result
- **Regular expressions** and **case sensitive** search
- **Filters**: parent documents, created on / edited on date ranges, fields to search in
- **Results** in tabs per type plus a combined view, sortable tables, position of each document in the tree
- **One click edit, info and preview**: elements open in a new manager tab, so the search results are kept
- **Search and replace history** for the whole session
- **Translatable**: English, Italian, German, Finnish, Japanese, Dutch, Russian

## Requirements

| | |
|---|---|
| **Evolution CMS** | 1.4.x or 3.x |
| **PHP** | 7.x or 8.x (tested on PHP 8.3) |
| **Database** | MySQL / MariaDB |

## Installation

1. Copy the `docfinder` folder to `/assets/modules/`.
2. In the manager open **Modules › Manage Modules**.
3. Create a new module called **Doc Finder**.
4. Insert this line as module code:

   ```php
   include(MODX_BASE_PATH . 'assets/modules/docfinder/docfinder.module.php');
   ```

5. Save the module.
6. Reload the manager to make Doc Finder appear in the modules section.

### Updating

Copy the new `docfinder` folder over the old one: the module code in the manager does not change.

---

## Changelog

### 1.9 · 08-Dec-26 · *by Nicola1971*

- **Evolution 3.x compatibility** (tested with the 3.5 manager theme):
  - CSRF token on every module request (3.5.8+ rejects `a=112` without it)
  - language codes (`it`, `en`, `de`…) mapped to the language files
  - `lang` attribute from the `lang_code` setting
- **Icons**: Font Awesome classes instead of the manager `$_style` keys (not available in Evolution 3), same look in 1.4 and 3.x
- **Date picker** requested through the module: Evolution 3 forbids PHP files under `assets/`, so `js/vlaCal.v2/inc/*.php` can no longer be called directly
- **Fix**: "replaced with" was always shown after a search (the script that hides it was never run)
- CSS and JavaScript files loaded with `?v=<version>`: after an update the browser does not keep using the old files

### 1.8.3 · 08-Dec-26 · *by Nicola1971*

- Edit and info links open in a new manager tab (`target="main"`): the search results are kept

### 1.8.2 · 18-Nov-26 · *by Nicola1971*

- Help icons and tooltips as in the Evolution 1.4 manager (`data-tooltip`, `js/tooltips.js`); fixed broken icons in the results
- All interface texts in the language files, JavaScript included (alerts, confirm, labels) and date picker (months, week days, week starting on Monday); complete Italian translation
- **Replace**: `AND`, `OR`, `NOT` inside words (e.g. *NOTIZIE*) no longer block the replace
- **Date picker**: PHP 8 fixes, years up to 2049, layout fixed inside the Bootstrap based manager theme

### 1.8.1 · 04-Nov-26 · *by Nicola1971*

- Version number in the module header

### 1.8 · 04-Nov-26 · *by Nicola1971*

- **PHP 8.x compatibility** (tested on PHP 8.3, still PHP 7 compatible)
- **Fix**: "older version of the PHx plugin" error on PHP 8 (old-style PHP 4 constructor in the bundled PHx parser was never executed)
- Bundled PHx parser renamed to `DocFinderPHxParser` (no collision with other `PHxParser` classes)
- **Fix**: TV matches in unpublished documents were dropped
- **Fix**: replace ignored the "case sensitive" option
- **Fix**: JS error after a replace (literal `$counter` in the script)
- Removed hardcoded Europe/Berlin timezone
- No more *Undefined variable / array key / property* warnings

<details>
<summary><strong>Older versions (1.0 – 1.7)</strong></summary>

### 1.7 · 05-June-16

- Translatable

### 1.6.1 · 05-March-14

- MODX Evolution package format

### 1.6 · 08-April-10

- Updated appearance for MODx Evolution
- Updated and bugfixed calendar functions (contribution by goldsky)

### 1.5.2 · 22-January-09

- Replaced PHP short tags with PHP long tags (contribution by goldsky)
- Removed `OnBeforeDocFormSave` and `OnDocFormSave` events in the replace function after controversial forum discussions whether these event calls belong there or not

### 1.5.1 · 01-December-08

- Added `OnBeforeDocFormSave` and `OnDocFormSave` events to the replace function

### 1.5 · 13-September-08

- **Resources added to Doc Finder**: you can now search and replace in templates, template variables, chunks, snippets, plugins and modules
- **JavaScript table sorting** added using MooTools and "sortable table" by [phatfusion](http://www.phatfusion.net)
- **Date ranges**: search within ranges for the created on and edited on date fields, with the Ajax date picker by R. Schoo ([base86.com](http://www.base86.com))
- Split search options in different tabs to gain a better overview
- Added the option "Search content only" to optionally narrow down the search to the content of documents and resources only
- Restructured and optimized plenty of code

### 1.2.1 · 23-Jun-08

- Fixed an HTML encoding problem that displayed special characters wrong if the manager frameset did not use UTF-8 as charset
- Fixed a PHP bug that displayed special characters wrong in the search history and the replace history
- Fixed a JS bug that prevented the search history and the replace history from working properly in some cases
- Fixed a PHP bug related to case sensitive search

### 1.2 · 16-Jun-08

- **Replace functionality added**
- Added a history for the replace terms
- Adapted results header info
- Added a counter row to the results table
- Fixed some CSS issues with Internet Explorer 7
- Replaced "info", "edit" and "open" texts in the results table with icons
- Fixed a PHP bug that caused a wrong display of published and hidemenu classes if the result was found in the document's TVs only
- Fixed a PHP bug that caused SQL errors with MySQL encodings other than UTF-8
- Fixed a PHP bug in the branch print function

### 1.1 · 19-Apr-08

- **Search within parents added**
- **Regular expressions are supported now**
- Search history shows the empty status now
- Fixed info link in the results list
- Fixed a PHP bug: `NOT` and `AND NOT` in the search string work now
- Fixed a PHP bug that caused an SQL error in case sensitive searches including the document id
- Fixed a couple of HTML errors
- Added a link to "Site › Home" for the branch with id 0

### 1.0 · 05-Apr-08

- Ajax powered results loading
- Remembers your search options for the whole session
- Edit, view or open a document with one click
- See the position of the document in the document tree
- See in which TV the search string has been found
- Use `AND`, `OR` or `NOT` in your search
- Search in all TVs or just in specific ones

</details>

---

## Credits

- **Created by** Bogdan Günther – [medianotions.de](http://www.medianotions.de)
- **Updated by** [Nicola1971](https://github.com/Nicola1971)
- Table sorting: "sortable table" by [phatfusion](http://www.phatfusion.net) · Date picker: vlaCalendar by R. Schoo ([base86.com](http://www.base86.com))

## License

[GNU General Public License](http://www.gnu.org/copyleft/gpl.html)
