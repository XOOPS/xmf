# XMF ChangeLog

## [Unreleased]

## [2.0.0-alpha4] - 2026-12-30

The fourth alpha for XOOPS 4.0. Names and methods can still change.

### Added

* `Module\Page::current()` gives the page that something else has opened already. XOOPS uses it for `$xoops->header()` in the administration.
* `Http\Message\HttpResponse::isPrivate()` tells whether an answer is for one visitor only: it sets a cookie, or its `Cache-Control` says `private`, `no-store` or `no-cache`.

### Changed

* `GuestPageCache` and `GuestFragmentCache` do not keep private answers. Before, a page had to leave the cache out itself.

## [2.0.0-alpha3] - 2026-12-29

The third alpha for XOOPS 4.0. Names and methods can still change.

### Added

* `Module\Page` opens a page of a module, gives values to its template and shows it. `Module\Visitor` is the person who looks at it, member or guest. `Module\Submission::received()` tells whether the visitor sent a form with a valid token. They do the same as `header.php`, `footer.php`, `$xoopsUser` and `$xoopsSecurity`, which still work.
* `Http\Middleware\XoopsCsrfChecker` connects `CsrfGuard` to the tokens of XOOPS.
* `Http\Message\HttpRequest::uri()` gives path and query.

### Changed

* XMF no longer asks for the class `Xoops` to find out whether it runs on XOOPS 2.6. So the core can use this name again. `Module\Admin::isXng()` is gone.
* `Module\Visitor::may()` uses all rights: those of the groups and those of a single member.
* `Auth\ModulePermissions` gets a `Visitor`.
* `Http\Middleware\CsrfGuard` also accepts the token from the field `XOOPS_TOKEN_REQUEST` of a form.

### Fixed

* `Http\Middleware\GuestPageCache` and `GuestFragmentCache` keep a page for every address and host name, also when a module does not set the attribute `uri`.

### Removed

* `Auth\CurrentUserProvider`. Use `Module\Visitor::current()`. `new CurrentUserProvider()` without a user was always a guest, also for a member. For the address of the visitor, use `IPAddress::fromRequest()`.

## [2.0.0-alpha2] - 2026-12-28

The second alpha for XOOPS 4.0. Names and methods can still change.

### Added

* `Repository\EntityRepository::saveIfUnchanged()` saves only when nobody has changed the same columns since the entity was read. Otherwise it throws an `OptimisticLockException`. Before, the second of two members who pressed the same button at the same time replaced the change of the first one.

* A widget field can read its choices from a class: `#[Prop(type: 'int', choices: CompetitionChoices::class)]`, or `"choices"` in a manifest. The class implements `Presentation\Widget\Choice\ChoiceProviderInterface`, and `WidgetRegistry::choiceProvider()` gives it to an editor. So a field shows "Riverside Soccer League" instead of 1.
* `WidgetRenderer::usableVariants()` names the variants that change something. Without a template engine, a variant with only a template has no effect.
* `ContentWidget` has a description for its picture.

### Removed

* `Http\Pipeline` and `Http\MiddlewareInterface`, which worked with arrays. Use `Http\Middleware\Pipeline` and `Http\Middleware\MiddlewareInterface`: a middleware gets an `HttpRequest` and returns an `HttpResponse`.

### Changed

* The actions of `Api\ApiController` get an `HttpRequest` and return an `HttpResponse`. To change an action, override `handleStore()` and the like: they run after the middleware, so nobody can test data without the right to send it. `Api\ApiResponse::toHttpResponse()` makes the answer.
* `Http\Message\HttpRequest::fromGlobals()` reads a JSON body, also for PUT. For broken JSON, and for a body without fields, an `ApiController` answers with status 400.
* `PropDefinition::$options` keeps the stored values as keys. Before, only the texts were left, so a form stored "Primary" where the widget expected "primary". `optionChoices()` gives both, and `PropSchema::validate()` compares the values. A text that was stored by the first alpha is read as its value.
* `AccordionWidget` uses `<details>`, so it opens with the keyboard and needs no script. Style sheets and scripts that used the `data-acc-*` attributes have to use `details` and `summary`.
* `EntityRepository::save()` and `Repository::save()` throw a `RuntimeException` when a row was not stored. Before, nobody noticed it, and the events were sent.
* `Bridge\HandlerToRepositoryBridge::get()` finds nothing for a key that is no number. Before, it read a ULID as a number and could return another record.

### Bug Fixes

* `ContentWidget` shows its subtitle and its picture, and the close button of `AlertWidget` closes the message.
* The texts of the counter, call to action and footer widgets have enough contrast (WCAG AA).
* A checkbox of `Form\FormBuilder` is a checkbox in the form. It was a hidden field, or a list without choices, so nobody could change it.
* `Permissions\CapabilityAssignmentStore` repairs a table that an XMF 2.0 from before the first alpha has created. Without the repair, members lost the rights of their groups.

## [2.0.0-alpha1] - 2026-12-28

XMF 2.0 is for XOOPS 4.0 and needs PHP 8.4. XOOPS 2.7 stays on XMF 1.6, XOOPS 2.8 on XMF 1.8. This is an alpha: names and methods can still change.

### Added

* Everything of XMF 1.6.3. Its tests run unchanged with 2.0.
* `Presentation`: tables, columns, actions and widgets as data. The theme decides how they look.
* `Repository`, `Query`, `Object` and `ValueObject` for the data of a module.
* `Container`, `Event`, `CommandBus` and `Queue`.
* `Http`, `Routing` and `Api`, and a client for requests to other servers, `Http\Client\SafeClient`.
* `Seo\StructuredData`, `Report`, `ImportExport`, `Webhook`, `Media` and `Blueprint`.

## [1.6.3] - 2026-12-27

### Changed

* `Language::load()`, which the module helper uses, loads language files with `xoops_loadLanguage()` on XOOPS 2.8.0 and later. Modules then get the texts of files that return an array, the text replacements of the site, and English for missing texts.
* The permission page and the permission matrix have dark colors when the theme sets `color-scheme: dark`. A module that wants the light colors sets `color-scheme: light` on the element around them.

### Bug Fixes

* `Database\Tables` reads default values correctly on MariaDB 10.2.7 and later. A copied table got `'new'` with its quotes as the default, and the text `NULL` where the original had no default.
* `Database\Tables` keeps the default of a `bit` column, and copies a column with `DEFAULT CURRENT_TIMESTAMP` on MySQL 8.

## [1.6.2] - 2026-12-23

### Added

* `I18n\Xoops\Catalog\DbOverrideProvider::forDomain()` returns all overrides of one language file. The XOOPS core needs them before it defines the constants of that file.

### Bug Fixes

* `Presentation\Column::date()` shows a timestamp in the time zone of the visitor, as `formatTimestamp()` does. It used UTC, so a time late in the evening could get the wrong day. Dates written as text are not changed.

## [1.6.1] - 2026-12-23

### Bug Fixes

* `Permissions\PermissionPage` counts the changed rights of single users in its message. When only those had changed, it reported "0 permission changes saved", although they were saved.
* `ImportExport\CsvFormat::read()` reads a file with a byte order mark whose first column name is in quotes. The quotes became part of the name.

## [1.6.0] - 2026-12-22

The library features that XOOPS 2.8 uses. No public method of 1.5 was removed.

### Added

* `Xmf\I18n`: translation engine with file catalogs, a fallback chain that ends in the existing language constants, plural rules, locale negotiation, a locale registry and database overrides.
* `Xmf\Permissions`: capabilities, permission matrix, workbench and scopes on top of the group permission gateway of 1.5.
* `Xmf\ImportExport`, `Xmf\Pagination` and `Xmf\Presentation`: file formats, paginated results and data tables. CSV output puts an apostrophe before text that a spreadsheet would run as a formula; `CsvFormulaPolicy::Preserve` switches this off.
* `PermissionSection` can exclude groups, for example guests. `PermissionPage` sends all ticks in one field and saves nothing when PHP cut the form off at `max_input_vars`.
* The permission pages take their texts from the site language (`_AM_XMF_PERM_*` in `language/<name>/xmf.php`).
* `Xmf\Versioning`: stores versions of content objects, compares them and restores an earlier one. It needs XOOPS 2.7 or later. An object uses its first integer field as its ID; override `getEntityIdField()` when that is not the key.
* `Module\Helper`: `trans()`, `transAdmin()`, `transUser()`, `transMail()` and `transCore()`. A helper keeps its module name before the module is installed, so install callbacks can load language files.
* `BlockPosition::toLogical()` and `toCssClass()` accept a text direction. The default keeps the 1.5 result.
* `Security\PathGuard::locale()` validates a locale tag. `PathGuard::resolveTarget()` accepts a path whose parent folders do not exist yet; `resolve()` stays as strict as in 1.5.

### Changed

* `Database\Migrate` also finds schema files with a dotted version, for example `module_2.4_migrate.yml`, when the canonical name does not exist.
* `Translator::keyFor()` also recognizes `_MODULE_MI_` constants, which the Profile module uses.

## [1.5.0] - 2026-12-17

### Changed

* Creating a missing key with `saveIfAbsent()` now requires a working file lock. A successful repair takes precedence over a competing repair. Check the return value and read the stored key again after a failed write.
* Permission changes on core MySQLi connections keep existing grants that still apply and remove only obsolete grants. InnoDB applies the changes together. MyISAM readers may see intermediate changes.
* On core MySQLi connections, permission replacement respects read-only requests and refuses to interrupt an existing transaction. The synchronizer reports `readFailed` in either case and leaves grants unchanged. Completing a change leaves the database connection open without starting another transaction.
* The permission helper returns false for a blank permission name or a negative item ID. The synchronizer still rejects invalid targets with an exception.

### Fixed

* Language files load only from the expected path. The loader rejects control characters and paths that resolve to a different location.
* Plain-text highlighting keeps shorter search terms when a term is too long for the pattern.
* This release includes the wrapped YAML fix from 1.4.2.

### Upgrade notes

* Stop older workers before restarting writers that share key storage. Allow only trusted accounts to modify key and language directories and their parents. On Windows, check the directory permissions.
* On POSIX thread-safe builds or systems without `umask()`, use a private key directory owned by the PHP account (mode 0700). These installations need `lstat()`, `posix_geteuid()` from `ext-posix`, `tempnam()` and `rename()`.
* Run permission replacement outside caller transactions. Check grants after `restoreFailed` or concurrent changes by other writers. Recycle the database connection if XMF reports that it could not confirm a lock release.

## [1.4.2] - 2026-12-17

### Bug Fixes
* Preserve UTF-8 text when reading wrapped YAML with LF, CRLF or CR line endings. A byte inside a multibyte character could previously be interpreted as a newline.

## [1.4.1] - 2026-12-12

### Bug Fixes
* `Key\FileStorage` accepts an empty system secret again, so keys stored with an empty prefix remain readable and can be updated without renaming them
* `Key\FileStorage::save()` clears the old target from OPcache before replacing a symbolic link with a new key file, so `fetch()` can read the new key even when `opcache.validate_timestamps` and `opcache.revalidate_path` are both off
* `Key\FileStorage` removes temporary key files even when PHP disables `is_file()`, `stat()` and `file_exists()` together. If cleanup fails, a warning names the temporary file to remove
* On Windows, `Key\FileStorage::delete()` removes directory symbolic links and junctions that block a key name, even when their target is gone. The target directory is left intact

## [1.4.0] - 2026-12-12

### Bug Fixes
* `Key\FileStorage::save()` replaces a key file by writing the new key in full to a file beside it and renaming that file over the key file, so a reader finds the old key or the new one and a write that fails leaves the old key as it was. A key file that is already there was written in place, where a failed write could leave it damaged. A key file that is read-only is still not replaced. The temporary file is created in the real path of the key folder; where that path cannot be resolved, nothing is written. Replacing a key therefore needs a key folder that the user PHP runs as can write: where it cannot, `save()` returns `false` with a warning and keeps the old key, where a key file that PHP could write was rewritten in place before
* `Key\FileStorage::fetch()` returns `false` without a warning for a key that does not exist (also a link to no file, and a key file deleted while OPcache, with `opcache.enable_file_override`, still holds a copy, where `stat()` is not disabled); the warning of the failed include reached the site's error handler. A key file that exists is read as before
* `Key\FileStorage::delete()` returns `false` without a warning for a key that does not exist, and removes a symbolic link that points to no file, which blocked the next creation of that key. Deleting a key that is a link removes the link, never the file it points to. A key that PHP can see but cannot remove gives `false` and a warning that names the key, not the file's path
* `Key\FileStorage` holds the system secret (the prefix of every key file name) to the characters a key name may have, and throws `\InvalidArgumentException` from every method, `saveIfAbsent()` and `replaceIfDamaged()` included, for a secret with any other character, so a constructor argument cannot carry a path
* `IPAddress::sameSubnet()` returns `false` for a net mask that is not a whole number from 0 to 32 (IPv4) or 0 to 128 (IPv6), given as an int or as a string of digits (surrounding spaces are ignored, so Protector's `24 / 56` setting still works); a value such as `1.5`, `24abc` or `2e1` was read as a number, and the IPv6 mask is passed to `strncmp()` as an int
* `Request::getMethod()` returns `''` without a warning when `REQUEST_METHOD` is missing (a command-line run) or is not a string, and the `METHOD` hash of `getVar()`, `hasVar()` and `setVar()` uses it
* `Request::getVar()` and the typed getters return the default for an array posted where a single value is expected: `getInt()` read such an array as `0` and `getString()` as `'Array'`, each with a PHP warning. The `ARRAY` and `NONE` types still return the array
* `Request::getHeader()` finds `Content-Type` and `Content-Length` where the server passes them as `CONTENT_TYPE` and `CONTENT_LENGTH`, without the `HTTP_` prefix, when `apache_request_headers()` is not available
* `Metagen::assignKeywords()` and `assignDescription()` assign the template variable `xoops_meta_keywords` or `xoops_meta_description`, which the theme reads, when no theme object exists yet, and `assignTitle()` and the others assign nothing when there is no template object; each call ended the request with an error there
* `Metagen::generateDescription()` adds the ellipsis only when text was cut off
* `Metagen::html2text()` turns `&iexcl;`, `&cent;`, `&pound;` and `&copy;` into UTF-8 characters; it wrote single Latin-1 bytes, which are invalid UTF-8
* `Module\Helper\GenericHelper` takes `$xoopsModuleConfig` as the current module's options only when it is an array, and reads them from the database otherwise: core leaves it unset for a module without options of its own, such as the system module, and the helper took that as the options. A module that does not exist has no options, so `getConfig()` returns the default; it ended the request with an error
* `Yaml::read()` returns `false` for a file name that is not a non-empty string; an array or an object made it end the request with a `TypeError`
* `Highlighter::apply()` never highlights inside a character reference or across its edge: searching `a &amp; b` for `amp` gave `a &<mark>amp</mark>; b`, a broken entity
* `Language::load()` loads a file only where it, or the folder it would be in, really exists inside the selected language folder: a path with a parent segment or a stream marker is refused and a link that leads to no file is not followed. The released loader checked a resolved file against the site root only
* `Module\Helper\Permission::getItemIds()` returns `[]` for an empty group list; core builds no group condition for it and returned every item
* `Database\TableLoad::extractRows()` returns `false` when the query fails, when reading the rows stops with a database error, or when the database throws, and frees the result in every case; it returned the rows read so far, or `[]`. `saveTableToYamlFile()` then returns `false` and leaves the file as it was, instead of writing an incomplete or empty export over it

### Changed
* XMF requires `ext-mbstring` in `composer.json`, which `Highlighter::applyPlainText()` uses: PHP's `mbstring` extension, or a package that provides it, such as `symfony/polyfill-mbstring`. Composer no longer installs XMF where neither is present
* `Key\FileStorage` writes every key file with mode 0600 (readable and writable by its owner only), and sets that mode on the temporary file before the first key byte goes in; where the mode cannot be set, nothing is written and the method returns `false`. A key file used to get the mode of any new file, and a replaced one kept its owner, group and mode; the new file belongs to the user PHP runs as. Outside Windows, replace a key as the user the site's PHP runs as (the PHP-FPM pool's user, or the web server's under mod_php): a key replaced from another account (a command-line one, say) can no longer be read by the site, unless its PHP runs as root. On Windows `chmod()` sets only the read-only attribute: who may read the file is decided by the access list it inherits from the folder. Outside Windows, on a PHP build that is not thread-safe, the temporary file is created owner-only (the umask is narrowed around its creation)
* `Key\FileStorage::save()` and `replaceIfDamaged()` replace a symbolic link in a key file's place by the key file itself, and `saveIfAbsent()` does so for a link that points to no file; the key is never written to where the link points, and the link's target is left as it was. A site whose administrator replaced a key file by a link to a file elsewhere gets a plain key file in its place on the next write, and the file the link pointed to no longer changes
* `Key\FileStorage::saveIfAbsent()`, and so `Key\Basic::create()` and `Jwt\KeyFactory::build()`, takes a lock on the key while it creates the key file, when it can, as `replaceIfDamaged()` already does for a repair. Where a lock was taken, an empty lock file is left beside the key file, named like it with `.lock` in place of `.php`. The file holds nothing and must not be removed: a lock file deleted while a request holds it lets a second request take a second lock on the same key, and both can then write it. A XOOPS site has one such file per key in `xoops_data/data` (for example `…-key-cacheid.lock` beside `…-key-cacheid.php`)
* `Key\FileStorage::saveIfAbsent()` without hard links moves the new key file into place only while it holds the key's lock, and only if no key file has appeared meanwhile; with neither hard links nor a lock it stores nothing and returns `false`. Before, the last of several concurrent requests won there
* `Key\FileStorage::save()` on Windows tries the rename up to five times with short pauses when another process has the key file open; `saveIfAbsent()` never tries a second time, and none of them waits when `rename()` is disabled
* `I18n\Translator::t()` no longer looks up a label followed by a line feed as a constant name
* `Language::load()` resolves the requested file and its English fallback with `I18n\Security\PathGuard` under the language folder, and returns `false` for a name, domain or language that is not a string or that would leave that folder; a domain may not hold `..` or a path separator
* `Language::load()` returns `false` for a name that holds a NUL byte; it threw `\InvalidArgumentException`
* `Module\Helper\Permission::savePermissionForItem()` replaces the grants through `Permissions\GroupPermissionSynchronizer`: when the current grants cannot be read nothing is written, and when a new grant cannot be saved it tries to put the previous ones back. It returns `true` only when the requested grants are in place or already were, where it always returned `true`; it returns `false` when the current grants cannot be read, when the item's lock is not granted within 10 seconds, when the grants cannot be removed, when the previous grants were put back, and when putting them back failed too (the item may then lack grants, or still hold ones this call added). It returns `false` for a module id below 1 or an empty permission name, and throws `\InvalidArgumentException` for a negative item id or a permission name of only spaces; a null or non-numeric item id is still read as item 0. The permission name is trimmed with PHP's `trim()` (spaces, tabs, line breaks, vertical tabs and NUL bytes) before the grants are read, so `' view'` reads and replaces the `'view'` grants. It no longer calls `deletePermissionForItem()`, so a subclass that overrides that method is bypassed
* `Request::get()` with the `METHOD` hash uses `getMethod()`, as `getVar()`, `hasVar()` and `setVar()` do: when `REQUEST_METHOD` is missing or not a string it returns the `$_REQUEST` values without a warning
* `IPAddress::sameSubnet()` returns `false` for a `null` net mask, which matched every address (IPv4 and IPv6), and for a float mask, also a whole one such as `24.0`, which worked as 24
* `Database\TableLoad::extractRows()` returns `false` where it returned the rows read so far or `[]` (see Bug Fixes): a caller that uses the result as an array must check for `false` first. `saveTableToYamlFile()` returns `false` in those cases, where it wrote the incomplete rows and returned `true`: a caller must check its result before it relies on the file

### Added
* `Request::getStrictInt($name, $default = null, $hash = 'default')`: the value only when it is a canonical decimal integer (`-?(0|[1-9][0-9]*)`), not trimmed or converted; anything else gives the default
* `Request::resetHeaders()`: clears the request headers that `getHeader()` read and keeps, for long-running workers and tests that change `$_SERVER`
* `Highlighter::applyPlainText($words, $body, $pre = '<mark>', $post = '</mark>')`: highlights terms in plain text and returns escaped HTML. The terms are matched in the raw text and every piece is escaped afterwards, so a term never matches inside an entity or markup the escaping produces; matching ignores case, where terms start at the same position the longest wins (a match that starts earlier is kept even when a longer term starts inside it), and at most the 32 longest distinct terms are used. A string of terms is split at ASCII white space. In text that is not valid UTF-8, case is ignored for ASCII letters only, and a match never splits a valid character
* `I18n\Security\PathGuard` and `I18n\Security\PathException`: checks language, module and domain names and resolves a relative path inside a folder, refusing NUL bytes, stream markers, parent segments, Windows device names, a link to no file and paths that leave the folder, also through a link
* `I18n\Catalog\ConstantTier`: tells whether a key is a language constant name (`KEY_PATTERN`) and returns its value when it is defined
* `I18n\Translator::keyFor($label, $moduleDirname)`: the `_MI_<MODULE>_…` constant whose value is a label that a module manifest evaluated, so an installer can store the key instead of the translated text; when several constants match, the one ending in `_NAME` is returned if exactly one does, otherwise the label, which is also returned when none matches
* `Permissions\GroupPermissionSynchronizer` with `synchronize()` and `synchronizeWithOutcome()` (the outcomes `UNCHANGED`, `REPLACED`, `READ_FAILED`, `LOCK_TIMEOUT`, `NOT_REMOVED`, `RESTORED`, `RESTORE_FAILED`), the `Permissions\GroupPermissionGateway` interface, `Permissions\CoreGroupPermissionGateway` for core's group permission handler, with an item lock (`withItemLock()`, a named database lock), and `Permissions\PermissionReadException`, which `CoreGroupPermissionGateway` throws when core's permission handler does not return a list. The synchronizer and `CoreGroupPermissionGateway` trim the permission name with PHP's `trim()` in every read and write. The synchronizer reads the current grants first and writes nothing when that read fails; it then adds the missing grants, deletes all of the item's grants and adds the requested ones, and tries to put the previous grants back when a write fails (best effort: see `synchronizeWithOutcome()`). A handler without a database connection is read through its own `getGroupIds()` and `getObjects()`, and must throw, or return no list (`false`, say), for a failed read: an empty list is taken as no grants. Between the delete and the second add, a reader sees no grants for the item: the item lock keeps out only other writers that take it
* `Module\Helper\Permission::checkPermissionForGroups($gperm_name, $gperm_itemid, $groups)`: checks a permission for the given groups instead of the current user's; the admin group passes, entries that are not positive integers are dropped, and an empty list gives `false`

## [1.3.4] - 2026-12-02

Same code as 1.3.4-RC6.

## [1.3.4-RC6] - 2026-12-02

### Bug Fixes
* `Key\FileStorage` drops the copy of a key file that OPcache holds when it writes or deletes the file, where PHP lets it (not under an `opcache.restrict_api` that excludes the site, or with `opcache_invalidate()` disabled), so a replaced or deleted key is no longer served from the cache where timestamp validation is off (`opcache.validate_timestamps=0`). `fetch()` that gets no key from a cached copy drops it and reads the file once more. With `opcache.enable_file_override`, `exists()` no longer reports a deleted key as still there
* `Key\FileStorage::fetch()` prints nothing: a key file that lost its opening PHP tag printed the key into the page. It returns `false` for such a file, as before
* `Key\FileStorage::fetch()` returns `false` for a key file whose code throws an `Error` as it runs (one damaged so that it names a constant or function that does not exist), as it does for one that does not parse, instead of letting the `Error` through; `replaceIfDamaged()` now replaces such a key, and `Jwt\JsonWebToken::decode()` returns `false` with it, as with a key file that does not parse (an `Error` that a key storage raises itself is still passed on). A warning that a site's error handler turns into an exception still reaches the caller of `fetch()`

### Added
* `Key\FileStorage::replaceIfDamaged()`: replaces a stored key that `fetch()` refuses, or that a check the caller passes does not accept, unless another request has replaced it already. Concurrent callers take a lock, a file named like the key file with `.lock` in place of `.php` that stays beside it; the first replaces the key and the others keep the replacement, as long as their own check accepts it. The key is replaced through `save()`; a missing key is stored as `saveIfAbsent()` stores it, so a key that `Key\Basic::create()` stores meanwhile is kept (a storage class that extends `Key\FileStorage` with its own `save()` but no `saveIfAbsent()` is called through its `save()`, as `Key\Basic::create()` calls it). Where the lock cannot be taken, the key is checked and replaced without it: of several concurrent callers that all find it damaged, the last to write wins. Only this method takes the lock, so a key that `delete()` removes and `Key\Basic::create()` stores again while it runs can still be replaced. A storage class that extends `Key\FileStorage` with its own `fetch()` is judged by its `fetch()` alone. Where OPcache cannot be made to drop a damaged copy of the key file (`opcache.restrict_api`, `opcache_invalidate()` disabled, a file cache only), a key file on disk that holds a key in the form `save()` writes, and that the caller's check accepts, is kept

## [1.3.4-RC5] - 2026-11-30

### Bug Fixes
* `Jwt\JsonWebToken::decode()` returns `false` for every token it cannot decode. A token whose header holds an `alg` or `kid` that is no string made the JWT library raise a `TypeError`, which `decode()` did not catch, so `Jwt\TokenReader::fromString()`, `fromCookie()`, `fromRequest()` and `fromHeader()` ended the request with an error instead of returning `false`. A value that is no string, or an empty one, is refused before the library sees it; a number used to be read as its text
* `Key\FileStorage::save()` creates a new key file under a temporary name and moves it into place, so a write that fails (a full disk, an interrupted request) no longer leaves an empty or partial key file where there was none. A key file that is already there, or a symbolic link in its place, is still written in place, as before. A failed write gives a warning that names the key and not the path, and `false` as before
* `Key\FileStorage::fetch()` returns `false` for a key file that holds no key. An empty file, which a failed write can leave behind, was read as the key `1`, and `Key\Basic::getSigning()` and `getVerifying()` gave that as the key; they now give an empty string, as for a key that does not exist. A file cut off inside the key stopped the request with a parse error and is refused the same way. A site with such a file can restore it from a backup, which keeps the tokens signed with that key valid, or delete it: `Jwt\KeyFactory::build()` then creates a new key, and tokens signed with the old one are no longer accepted. `Key\Basic::getSigning()` and `getVerifying()` do not create a key themselves; a caller that uses `Key\Basic` directly calls `create()` first
* `Key\Basic::create()` no longer replaces a key that another request stored at the same moment: with `Key\FileStorage` the first of several concurrent requests stores its key and the others keep using that one. This needs hard links (a file system that has them, and PHP's `link()` not disabled); without them, or with a symbolic link in the key file's place, the last request still wins, as before. A storage class that extends `Key\FileStorage` is still called through its own `save()`

### Added
* `Key\FileStorage::saveIfAbsent()`: stores a key only when none of that name exists, and tells the caller whether it did

## [1.3.4-RC4] - 2026-11-21

### Bug Fixes
* `Yaml`: outside XOOPS 2.6, a failure of the YAML library (text that does not parse, a value of the wrong type) is thrown as a `\RuntimeException` instead of raised with `trigger_error(E_USER_ERROR)`, which PHP 8.4 deprecated. XOOPS 2.6 is unchanged: it receives the failure as a `core.exception` event and the method returns `false`, so code that also runs there keeps its `false` check next to the `catch`. On a XOOPS 2.5 or 2.7 site the page stops with the error page as before, because the XOOPS error handler ended the request on that error; a caller can now catch the exception. A `\RuntimeException` is passed on as it is (the parse and dump exceptions of symfony/yaml are such), any other failure is wrapped with the original as `getPrevious()`. A missing, unreadable or oversized file still returns `false`. **Changed**: the logged entry names the exception class and the place it was thrown, where it used to carry the bare message and point to `Yaml::logError()`; and code that runs without the XOOPS error handler (a command-line script, a test, a handler that returns from `E_USER_ERROR`) and relied on `false` after the error has to catch `\RuntimeException`
* `Yaml::save()` and `saveWrapped()`: an error thrown by the file function (a file name with a NUL byte, or one that is no string) gives a warning and `false`, like any other failed write; it was raised as `E_USER_ERROR`, or on XOOPS 2.6 sent to the `core.exception` event. The warning for a failed write names the file without its path, as the one for a failed read does; PHP's own warning carried the full path
* `Yaml::saveWrapped()` writes nothing and returns `false` when `dumpWrapped()` has nothing to give (a value whose YAML text is `0`); it wrote an empty file over the existing one and returned `0`
* `Database\Migrate::getTargetDefinitions()` throws its documented `SchemaDefinitionException` for a definition file that does not parse, with the parser's exception as `getPrevious()`. On XOOPS 2.6 it threw that exception already and still does without a previous one, because `Yaml::read()` returns `false` there

### Security
* `Key\FileStorage`: a key name may hold only letters, digits, dot, underscore and hyphen. `save()`, `fetch()`, `exists()` and `delete()` throw `\InvalidArgumentException` for any other name. The name is part of the name of a file that `fetch()` includes, and a direct call used it unchecked. Keys made through `Jwt\KeyFactory` or `Key\Basic` already had their name reduced to letters, digits, underscore and hyphen, so they keep their files; only a name with none of those characters (`'.'`), which used to share the file `…-key-.php`, is now refused

## [1.3.4-RC3] - 2026-11-20

### Bug Fixes
* `Security\Serializer::toJson()`: an `ArrayIterator` in the data no longer raises "Method ArrayIterator::getFlags() is deprecated since 8.6" on PHP 8.6. The size guard still reads the iterator's `STD_PROP_LIST` flag, which `json_encode()` honours on every PHP version, without that call (#235)

## [1.3.4-RC2] - 2026-11-14

### Code Style
* Strings without escape sequences or interpolation use single quotes instead of double quotes across `src/` and `tests/` (#229, #232). Values are unchanged (`Metagen::ELLIPSIS` is still `...`); there are no behaviour changes

## [1.3.4-RC1] - 2026-11-10

### Security
* `Security\Serializer::fromPhp()`/`fromLegacy()`/`from()`/`tryFrom()`: a payload containing an object (`O:`), custom-serialized class (`C:`) or enum (`E:`) whose class is not in the allowed classes (none by default) is rejected before `unserialize()` runs; `allowed_classes` alone still autoloaded an unlisted enum class and returned the case on PHP 8.1+. Declared lengths past the end of the payload are rejected. Text that only looks like such a token inside an ordinary string is not affected; inside the body of an allowed `C:` class, whose format the class defines, it is rejected. Trailing bytes after the value, including after a serialized `false`, are ignored as `unserialize()` does. BC: a stored object is rejected instead of returned as `__PHP_Incomplete_Class`. The blanket NUL-byte rejection, a heuristic for object payloads, is replaced by this check, so binary strings (`random_bytes()` output) now round-trip. `detect()` recognizes a plain or base64 enum payload as PHP or legacy format instead of `AUTO`. `Module\Helper\Session::get()` reads through `Serializer`, so it returns `false` for a stored object, enum or non-string value, and `set()` throws for a value `get()` could not read back
* `Security\Serializer::toJson()`: numbers, booleans and `null` count against the size guard at their encoded length instead of one byte, so data sharing an array of large integers or long floats between references is rejected before `json_encode()` builds tens of megabytes
* `Highlighter::apply()`: each text segment is highlighted in one pass instead of copying the rest of the segment for every match, so the cost grows linearly with the number of matches
* `Highlighter::apply()`: markup is read as a browser's HTML tokenizer reads it. Raw text elements (`script`, `style`, `textarea`, `title`, …) are skipped up to their end tag, a quote opens an attribute value only right after `=`, and `<!-->` ends a comment. Script text that looked like a comment, or a quote inside an unquoted value, could make the scan end a tag early and insert a highlight inside an attribute, turning inert markup there (`data-z='<img src=x onerror=…>'`) into a live tag. A comment also ends at `--!>`. Where the tokenizer's state depends on what the scan does not track, nothing after it is highlighted: CDATA and raw text element names after an `<svg>` or `<math>` start tag (foreign content parses them differently), script text holding `<!--` (its escape states let `</script>` not end it) and `noscript` holding markup (parsed as tags when scripting is off)
* `Highlighter::apply()`: a term repeated in any case is highlighted once and at most 32 distinct terms are highlighted; each term rescanned the whole body including every earlier wrapper, so repeated terms cost quadratic time. Case variants are found with the same `/iu` matching the highlight uses, without mbstring, and a non-ASCII variant (`Ä` after `ä`) is still looked for in text that is not valid UTF-8, where matching is bytewise
* `FilterInput`: URL attributes (`href`, `src`, `srcset`, `action`, `formaction`, `poster`, `xlink:href`, …) keep a value only when it has no scheme or uses `http`, `https` or `mailto`, so allowed tags can no longer carry `data:` links; `dynsrc` and `lowsrc` are checked too, and only `srcset` and `imagesrcset` are split at commas, so a single URL such as `/docs/a,b:c` is kept
* `Metagen`: plain text built from HTML (`getSearchSummary()`, descriptions, keywords, titles) has complete tags removed again after entities are decoded, and any other `<` before a letter, `/`, `!` or `?` is followed by a space, so encoded markup (`&amp;amp;lt;b&amp;amp;gt;`, `&#x3c;svg&#x3e;`) no longer comes out as a live tag in a summary a template prints unescaped; text such as `x <5` is kept
* `Metagen::getSearchSummary()`: only the first 32 distinct search terms are looked for (terms differing only in case count once), since each one scans the whole text
* `Mail\SendmailRunner::deliver()`: the path as given is run only when it still resolves to the validated target and every link in its chain (`/usr/sbin/sendmail` → `/etc/alternatives/mta` → …, a linked directory, not just the first link) and every directory a `..` leaves sits in a directory closed to group and other writes and owned by root or the PHP process's user; a writable directory holding a later link made the swap after validation possible again

### Bug Fixes
* `Highlighter::apply()`: returns the highlighted body for long input; text of about 40 KB or more outside tags exhausted the PCRE JIT stack and `null` was returned. A comment ends at its `-->` however long it is. Invalid UTF-8 is kept byte for byte (it was replaced by `?`); in such text, and for a search term over 8 KB, only ASCII letters match in either case

## [1.3.4-Beta1] - 2026-11-02

### Security
* `FilterInput`: arrays are filtered at every nesting level (nested values were returned unfiltered; arrays deeper than 32 levels are dropped); `clean()` uses the calling class's own instance, so a subclass's policy no longer applies to later `FilterInput::clean()` and `Request` calls; `WEBURL` reads the scheme as a browser does, so `javascript:1/alert(1)` and `data:80/...` (which `parse_url()` takes for `host:port` with no scheme) are rejected, as is a relative value `parse_url()` misreads as having a host (`good.example/a:80/x`); it rejects values containing a backslash (`/\host` is protocol-relative in browsers) and values `parse_url()` cannot parse (their scheme went unchecked), and values with an `&` before the first `/`, `?` or `#`, where an entity such as `javascript&colon;` hides a scheme the browser decodes, or that start with `/&` (`/&sol;host` decodes to the protocol-relative `//host`); an `http`/`https` URL must have a host (`https:/&sol;host`, `http:/host` and `https:host` reach `host` in browsers), and its authority may not contain `&` or `%` (`https://evil&sol;@good` is `evil` to a browser but `good` to `parse_url()`)
* `Database\Tables`: unforced writes from `executeQueue()` are refused while the core's `allowWebChanges` is false (GET requests), as before 1.3.1; `executeQueue(true)` still runs them. `executeQueue()` keeps the error `execSql()` recorded instead of replacing it with the connection's last error, which is empty after a refused write
* `Database\Tables`/`Database\TableLoad`: caller-supplied table, column and index names are backtick-quoted with embedded backticks doubled (including `TableLoad::countRows()`/`extractRows()`/`truncateTable()` and `Tables::dropIndexes()`, which did not quote at all); `INFORMATION_SCHEMA` lookups quote the table and schema names as string literals; an index column prefix length must be numeric (`name(20)`). Index column lists read back from an existing table (`getTableIndexes()`) keep their unquoted form, which `Migrate` compares against. A name that is not a string or int throws `InvalidArgumentException`
* `FilterInput`: tag filtering walks the input by offset instead of copying the remaining text for every tag and attribute, and caps the bytes its close-tag searches scan at 32 passes over the input, so its cost grows linearly with input size (a ~1.4 MB value took over 20 seconds per pass; one tag with many attributes, a long run of `<`, or, in blacklist mode, many distinct tag names without a close tag, were as slow or slower). Output is unchanged, except that once the cap is reached a tag whose name has not been searched yet is written self-closed (`<x />`)
* `Security\Serializer::toJson()`: data whose JSON form must exceed 5 million bytes is rejected before `json_encode()` builds it; unserialized data sharing one array between references (as `SerializableTrait::migrateSerializedData()` converts) expanded a payload of a few hundred bytes until memory ran out. The value a `JsonSerializable` object returns is counted too, so `jsonSerialize()` is called once more. The bytes of string values, object keys (integer keys too), array brackets and commas count as well, so `array_fill(0, 2000000, [])` or one string shared by many entries (`array_fill(0, 1000, $long)`) is rejected before encoding instead of after; a backed enum counts as its backing value, which is all `json_encode()` writes, and an object by the entries `json_encode()` writes for it, so the contents of an `ArrayObject` or `ArrayIterator` count too
* `Highlighter::apply()`: a `>` inside a quoted attribute value no longer ends the tag, so a term (such as one containing a quote) is never highlighted inside an attribute, where the inserted markup could close the tag early and turn the rest of the attribute into live HTML; comments (`<!-- -->`) and declarations (`<!DOCTYPE>`) are not highlighted either (highlighting `--` left a comment unclosed), nor is text inside `<?...>`, which a browser reads as a comment ending at the first `>` (a highlight there closed it early and activated the markup after it); after an unclosed quote or comment nothing is highlighted
* `Mail\SendmailRunner::deliver()`: the path as given (a symlink) is run only when every directory above it is owned by root or the PHP process's user and is not writable by group or other (requires ext-posix; POSIX ACLs are not checked); otherwise the validated canonical target runs, so a link swapped after validation cannot run another program
* `Module\Helper::getHandler()`: handler names must consist of letters, digits and `_`; a name holding `/` or `.` could include a PHP file outside the module's `class/` directory
* `Yaml::read()`/`readWrapped()`: reads stop at the 2 MB limit, which was checked only against the reported file size
* `Debug::startTrace()`: refuses to start when `$collect_params` asks for less than full parameter values (below 3) and the installed Xdebug cannot honour it: Xdebug 3.0–3.2 always record them, and 3.3+ can only leave them out (`0`) or record them in full. It also refuses when `xdebug.collect_params` cannot be changed at runtime (locked with `php_admin_value`), and when `$collect_return` is off but `xdebug.collect_return` stays on
* `Security\SerializableTrait::migrateSerializedData()`: control characters in the property name and error message are escaped in the failure log, so one failure is one log line
* `Metagen::getSearchSummary()`: duplicate search terms are searched once, and the search stops at a match at the start of the text

### Bug Fixes
* `Highlighter::apply()`: empty search terms (leading or trailing space, `''` in the array) are skipped instead of looping until memory runs out
* `Debug`: first use no longer re-enables Kint when the application disabled it
* `Database\TableLoad::countRows()` returns 0 when the query fails instead of raising a warning
* `Database\Migrate`: target key column lists are normalized to the unquoted form `getTableIndexes()` reports (`` `id`, `title`(20) `` becomes `id, title (20)`), so unchanged indexes are no longer dropped and recreated and pre-quoted names are not quoted twice; an empty column entry throws `SchemaDefinitionException`. A column name holding a literal double quote is CSV-encoded before it reaches `Tables`, so `"id"` is not read as the enclosed value `id`. `Tables::addPrimaryKey()` accepts a prefix length (`code(8)`) like `addIndex()`

### Tests
* `FileStorageTest` keeps its key files, which `fetch()` includes as PHP, in a private directory instead of a fixed name in the shared temp directory

## [1.3.3] - 2026-10-14

### Security
* `ProxyCheck`/`IPAddress::fromRequest()`: the `proxy_env` header is only used when `REMOTE_ADDR` is listed in the new `$xoopsConfig['proxy_trusted']` (addresses or CIDR ranges, array or comma-separated). Entries are read from right to left, skipping trusted proxies, and any entry that is not an IP address stops the search. IPv4-mapped IPv6 addresses (`::ffff:10.0.0.1`, as a dual-stack listener reports an IPv4 peer) match IPv4 entries. **Sites that set `proxy_env` must add `proxy_trusted`**; until then the peer address is used (#187)

### Bug Fixes
* `ProxyCheck`: parse RFC 7239 `Forwarded` values case-insensitively, respect quoted delimiters, strip node ports, reject elements with zero or several `for` parameters, and stop at any node that is not an IP address with an optional numeric port (#189)
* `I18n\BlockPosition`: default side values now match XOOPS (0 = left, 1 = right) (#188)
* `Mail\SendmailRunner`: new `$timeout` constructor argument (default 30 seconds) limits a delivery, including process exit, and stops the process with SIGTERM, then SIGKILL; lone CR line endings are normalized; stdout/stderr buffers are capped (#190)
* `Security\Serializer`: `fromLegacy()` accepts serialized `null`, short and gzip payloads (rejecting data after the gzip stream), and every payload `toLegacy()` can produce; `detect()` recognizes gzip legacy payloads and skips oversized input; `jsonOnly()` enforces the size limit; the legacy logger reports the actual call site (#191)
* `Security\SerializableTrait::migrateSerializedData()` keeps the stored data when it cannot be decoded (#192)
* `Database\Tables`: `CURRENT_TIMESTAMP` defaults of `TIMESTAMP`/`DATETIME` columns reported as `current_timestamp()` or with a precision are no longer quoted and are rendered in the canonical `CURRENT_TIMESTAMP` / `CURRENT_TIMESTAMP(n)` form so `Migrate` does not alter the column on every run, and the same text in a string column stays a quoted literal (#193); tables with functional index key parts are refused with an error instead of loading a wrong index definition (#194)
* `Database\Migrate`: `getCurrentSchema()` leaves out missing tables instead of writing an empty definition; `getCurrentSchema()`, `saveCurrentSchema()`, `getSynchronizeDDL()` and `synchronizeSchema()` throw `RuntimeException` when a table cannot be read, instead of treating it as missing (#194, #195)
* `Jwt\TokenReader::fromHeader()`: custom headers accept `Bearer <token>` again, as in 1.2.x (#196)
* `FilterInput::cleanVar()` accepts a `null` type, which `Request::getHeader()` passes, without a PHP 8.1+ deprecation
* `Ulid::getDateTime()`: document `@throws \RuntimeException`

### Tests
* Add `Serializer` and `SerializableTrait` tests

## [1.3.2] - 2026-10-06

### Security
* `FilterInput`: filtering always terminates (`<>` followed by text exhausted memory; passes are now capped at 10), name checks are anchored with `\z`, attribute names must start with a letter, `on*` handlers are matched case-insensitively, URL schemes are checked entity-decoded, and stripped text keeps no tag opener (GHSA-8j4x-8r8r-5jgw, GHSA-pf53-59r5-mhjv)

### Bug Fixes
* `StopWords`: correct the `$stopwordList` type (#182)

### Infrastructure
* Least-privilege workflow permissions (#183); CI action bumps and pinned-version comment fixes (#175–#178, #180, #181, #184–#186); allow `squizlabs/php_codesniffer` ^4.0 (#177)
 
## [1.3.1] - 2026-07-02

### Security
* Migrate `TableLoad` and `Tables` write/DDL execution off the deprecated `queryF()` to `exec()` where the connection provides it, so these statements pass through Protector's `dblayertrap` SQL inspection. A `queryF()` fallback keeps XOOPS 2.5.x/2.6.x cores (which predate `exec()`) working, and `Tables::execSql()` now routes reads through `query()` and writes/DDL through the write path (#172)

### New Features
* **Metagen**: add a multilingual normalization hook so title/keyword generation can be localized (closes #86) (#169)
* **Helper**: add `GenericHelper::relativeUrl()` for root-relative module URLs (closes #39) (#168)

### Bug Fixes
* **Module\Admin**: `menuIconPath()` now returns a usable icon path under XNG (#166)
* Resolve PHPStan level-max findings in `FilterInput` and `Ulid`; baseline `Direction` false positives (#167)

### Infrastructure
* CI dependency bumps: `actions/checkout` 6→7 (#165), `codecov/codecov-action` 6.0.0→7.0.0 (#160, #164), `SonarSource/sonarqube-scan-action` 8.0→8.2 (#159, #163), `shivammathur/setup-php` 2.37.0→2.37.2 (#162)

## [1.3.0-RC1] - 2026-04-06

### Security
* Fix wrapped YAML (`dumpWrapped`) using `__halt_compiler()` guard instead of PHP block comment to prevent code execution when YAML content contains `*/` or `<?php`
* Fix JWT claim validation using strict comparison (`!==`) to prevent type-juggling bypass in `JsonWebToken::decode()`
* Fix JWT `TokenReader::fromHeader()` to require `Bearer` scheme for Authorization headers; custom headers still accept bare tokens
* Fix `TableLoad::loadTableFromArray()` to escape backticks in column names, preventing identifier injection
* Fix `FilterInput::WEBURL` to reject protocol-relative URLs (`//evil.example`) that bypassed scheme validation
* Fix `Tables::quoteDefaultClause()` to escape single quotes in DDL default values, preventing broken migrations
* Harden `Serializer::fromLegacy()` gzip decompression with streaming inflate and size-enforced chunking to prevent zip-bomb memory exhaustion

### Bug Fixes
* Fix `Metagen::purifyText()` calling `html_entity_decode()` without explicit encoding (now uses `self::ENCODING`)
* Fix `Metagen::purifyText()` replacing literal `'\n'` instead of actual newline characters
* Fix `SendmailRunner` hanging indefinitely when `$rfc822` is empty by closing stdin immediately

### Changed
* Wrapped YAML files now use `<?php __halt_compiler(); ?>` instead of `<?php /* */ ?>` format; `loadWrapped()` reads both old and new formats transparently
* Replace `header('HTTP/1.0 404 Not Found')` with `http_response_code(404); exit;` in all directory index guards

## [1.3.0-beta1] - 2026-02-22

### Breaking Changes
* **Raise minimum PHP version from 7.4 to 8.2** — drop support for PHP 7.4, 8.0, and 8.1
* Require PHPUnit ^11.0 only (drop ^9.6 and ^10.0)
* Require Symfony YAML ^6.0 || ^7.0 (drop ^5.4)
* Require kint-php/kint ^6.0

### New Features
* **I18n namespace** (PR #120): Add `Xmf\I18n` with RTL/LTR-aware utilities
  - `Direction` — automatic text-direction detection (LTR/RTL) with caching and legacy XOOPS constant support
  - `BlockPosition` — map physical sidebar positions to logical start/end and CSS classes
  - `ImageResolver` — resolve locale- and direction-specific image assets with fallback chains
  - `Translator` — simple translation helper resolving XOOPS-style language constants
* **Security\Serializer** (PR #121): Add secure serialization toolkit under `Xmf\Security`
  - `Serializer` — secure serialize/deserialize with JSON, PHP native, and legacy format support, automatic format detection, and size/security validation
  - `Format` — serialization format constants (JSON, PHP, LEGACY, AUTO)
  - `SerializableTrait` — trait for XoopsObject integration with property-level serialize/deserialize and legacy-to-JSON migration

### Infrastructure
* Update CI matrix to PHP 8.2–8.5; move lowest-deps test to PHP 8.2
* Remove PHPStan skip condition for PHP 7.4/8.0 (now runs on all matrix entries)
* Add `cacheDirectory` to `phpunit.xml.dist` (PHPUnit 11 feature)
* Set PHP 8.2 in Scrutinizer config to fix OpenSSL build failure
* Update README requirements to PHP 8.2+

## [1.2.33-beta3] - 2026-02-08

### Infrastructure
* Pin all GitHub Actions to full commit SHA hashes to prevent supply-chain attacks
* Add SonarCloud analysis workflow (`sonarcloud.yml`) with coverage reporting
* Add Qodana static analysis workflow (`qodana.yml`) pinned to `jetbrains/qodana-php:2025.2`
* Add Dependabot configuration for Composer and GitHub Actions updates
* Add Renovate configuration with auto-merge for patch updates and stability windows
* Add Codecov coverage upload to CI workflow
* Skip PHPStan on PHP 7.4/8.0 (baseline uses PHPStan 2.x format, incompatible with PHPStan 1.x)
* Fix PHP version comparison in CI from lexicographic `>= '8.1'` to explicit `!= '7.4' && != '8.0'`
* Fix SonarCloud token check from `env.SONAR_TOKEN` to `secrets.SONAR_TOKEN` for fork PR compatibility
* Add repository guards (`if: github.repository`) to Qodana and SonarCloud workflows
* Replace `phpcs.xml.dist` with `phpcs.xml`; use `severity=0` for line-length rule
* Remove legacy `phpunit10.xml.dist` (consolidated into `phpunit.xml.dist`)
* Add `sonar-project.properties`, `qodana.yaml`, `renovate.json` to `.gitattributes` export-ignore
* Streamline CI workflow: split test step into coverage/non-coverage, simplify matrix

### Changed
* Fix CHANGELOG: move Ulid overhaul from v1.2.32 to v1.2.33-beta2 (correct release)
* Fix CHANGELOG: correct 11 release dates to match GitHub release timestamps
* Fix CHANGELOG: add missing PRs #118, #119, #122

## [1.2.33-beta2] - 2026-02-07

### Bug Fixes
* Fix `Request::setVar()` writing to literal key `'name'` instead of variable `$name` for ENV and SERVER superglobals
* Fix `FilterInput` hex entity decode (`&#xNN;`) producing null bytes instead of correct characters on PHP 7+; use `html_entity_decode()` for proper Unicode support
* Fix `Metagen::html2text()` discarding `preg_replace_callback()` result for numeric HTML entities; use `html_entity_decode()` with `self::ENCODING` for codepoints > 255
* Fix XSS in `Module\Admin` config methods (`addConfigError`, `addConfigAccept`, `addConfigWarning`) by escaping output with charset-aware `htmlspecialchars()`
* Fix `IPAddress::normalize()` passing `inet_pton()` false result to `inet_ntop()` for invalid IPs
* Fix `Language` using unqualified `XOOPS_ROOT_PATH` constant (resolved as `Xmf\XOOPS_ROOT_PATH` in namespaced context)
* Fix `Request::getInt()`, `getFloat()`, `getBool()` return types to match PHPDoc via explicit casts
* Fix `Migrate::getTargetDefinitions()` checking `null` instead of `false` for `Yaml::read()` failure
* Fix `Tables::executeQueue()` passing potentially non-string `$ddl` to `execSql()` after `renderTableCreate()` failure
* Fix `JsonWebToken::create()` passing `ArrayObject` to `JWT::encode()` which only accepts `array`

### Security
* Harden `Key\FileStorage::save()` to use `var_export()` instead of string interpolation for PHP code generation
* Add `allowed_classes => false` to `unserialize()` in `Module\Helper\Session::get()` to prevent PHP Object Injection
* Harden `Language::loadFile()` with `realpath()` and boundary-safe directory validation to prevent path traversal
* Add 2MB file size limit to `Yaml::read()` and `Yaml::readWrapped()` to prevent memory exhaustion
* Harden `Yaml` with `is_readable()` pre-check, suppressed `file_get_contents()` warnings, `filesize()` false checks; widen exception catches to `\Throwable`
* Preserve `Jwt\JsonWebToken::decode()` `object|false` API contract (no longer throws on decode failure)
* Remove dead `get_magic_quotes_gpc()` calls from `Request` (function removed in PHP 8.0)

### Ulid class overhaul (breaking changes)

**New features:**
* Add `Ulid::generateMonotonic()` for strictly increasing ULIDs within the same millisecond
* Add `Ulid::resetMonotonicState()` to reset monotonic generation state
* Add `Ulid::currentTimeMillis()` as the canonical way to get millisecond timestamps
* Add `Ulid::getDateTime()` to extract a `DateTimeImmutable` (UTC) from a ULID
* Add `Ulid::compare()` for case-insensitive ULID comparison
* Add `Ulid::toBinary()` / `Ulid::fromBinary()` for 16-byte binary conversion (requires ext-bcmath)
* Add `Ulid::toUuid()` / `Ulid::fromUuid()` for UUID bidirectional conversion (requires ext-bcmath)
* Add `Ulid::decode()` to split a ULID into its time and randomness components
* Add `Ulid::isValid()` for full ULID validation including timestamp overflow check
* Add `BINARY_LENGTH`, `MAX_TIME`, `TIME_LENGTH`, `RANDOM_LENGTH`, `ULID_LENGTH` constants
* Enforce 64-bit PHP requirement across all timestamp operations (32-bit builds throw `RuntimeException`)
* `generateMonotonic()` handles random portion overflow by advancing the logical timestamp

**Breaking changes:**
* `decodeRandomness()` now returns a 16-character base32 string instead of an integer
* `microtimeToUlidTime()` is deprecated; use `currentTimeMillis()` instead
  - The old method incorrectly subtracted a Y2K epoch offset; the new behavior uses standard Unix epoch milliseconds per the ULID spec
* `encodeRandomness()` reimplemented with optimized bit-packing algorithm for correct 80-bit extraction

**Ulid bug fixes:**
* Fix `getDateTime()` to always return UTC regardless of system timezone
* Fix `decodeTime()` to fully validate the ULID via `isValid()` (rejects invalid chars, overflow, wrong length)
* Fix `decodeRandomness()` to validate the full ULID (including time portion), not just the random part
* Sanitize exception messages to avoid leaking full ULID values into logs

**Ulid test improvements:**
* Replace sleep-based ordering tests with `generateMonotonic()` to eliminate CI flakiness
* Fix spec vector test comment and assertion (correct UTC time: 22:36:16, not 23:29:36)
* Fix `testDecodeTimeThrowsExceptionForInvalidCharacter` to place invalid char in time portion
* Fix `testGenerateMonotonicIncrementsRandomPortion` to always perform assertions (retry loop)
* Update all `@covers` annotations to use FQCN (`\Xmf\Ulid::method`) for PHPUnit 10+ compatibility
* Use `expectExceptionMessageMatches()` for more robust exception message assertions
* Reduce `testRandomnessDistribution` iterations (10000 to 1000) with wider tolerance to improve speed

### Changed
* Use strict comparison (`===`) instead of loose (`==`) in `FilterInput` attribute filtering and `Database\Tables` column lookups
* Fix `FileStorageTest` namespace from `Xmf\Key` to `Xmf\Test\Key` to match autoload-dev configuration
* Fix trailing semicolons in `@throws` PHPDoc tags in `Jwt\JsonWebToken::create()`
* Update composer.json by @mambax7 in #119
* Update composer, phpstan, phpcs by @mambax7 in #122

### Removed
* Remove redundant `paragonie/random_compat` dependency (native in PHP 7+)

### Infrastructure
* Add PHPStan stub files for XOOPS framework classes to eliminate ~524 false-positive errors
* Configure `phpstan.neon` to scan stubs directory
* Move changelog to `CHANGELOG.md` at repo root; `docs/changelog.md` now redirects
* Simplify `.scrutinizer.yml` to analysis-only; move `stubs/` from `excluded_paths` to `dependency_paths` for constant/class resolution
* Add dedicated PHPStan, PHPCS, and code coverage jobs to GitHub Actions CI workflow
* Generate PHPStan baseline (`phpstan-baseline.neon`) with ~546 existing errors for incremental cleanup
* Add `composer baseline` script with backup/restore safety for PHPStan baseline regeneration
* Update `.gitignore` to exclude `build/` directory (coverage output)
* Update `.gitattributes` with export-ignore for PHPStan, PHPUnit, and stub files

### Tests
* Add unit tests for `Request::setVar()` ENV and SERVER branches
* Add unit tests for `FilterInput` hex and decimal entity decode
* Add unit test for `Metagen::html2text()` numeric entity conversion
* Add unit test for `IPAddress::normalize()` invalid IP handling
* Add unit tests for `Yaml::read()` and `Yaml::readWrapped()` file size limits

## [1.2.33-beta1] - 2025-09-10

* updating copyright by @mambax7 in #114
* update composer.json by @mambax7 in #115
* add php_codesniffer and phpstan by @mambax7 in #116
* add SendmailRunner by @mambax7 in #117
* update phpstan and php_codesniffer versions by @mambax7 in #118

## [1.2.32] - 2025-03-10

* Update firebase/php-jwt to 6.11.0 with PHP 7.4 compatibility

## [1.2.31] - 2024-11-28
* Updated Debug for Kint changes (mamba)
* Added Issues Template (mamba)
* PHP 8.4 Implicitly nullable parameters (mamba)
* Update PhpUnit versions (mamba)
* Upgrade Smarty to 4.5.5

## [1.2.30] - 2024-06-16
* Upgrade Smarty to 4.5.3

## [1.2.29] - 2023-12-05
* Add Random::generateSecureRandomBytes()
* Replace random_bytes() with generateSecureRandomBytes() for PHP 5.6

## [1.2.28] - 2023-11-01
* Updates to library dependencies
* PHP 8.0 Error Suppression operator issues
* Handle case of no permissionHandler found
* Adds ULID support
* Cosmetic and code improvements

## [1.2.27] - 2023-03-19
* Update to firebase/php-jwt 6.0.0

## [1.2.26] - 2022-04-16
* Add Xmf\Module\Helper\Permission::getItemIds($gperm_name, $gperm_groupid)
* Use new module version in XoopsCore25
* Fix issues in Xmf\Database\Tables and Xmf\Database\Migrate
* Fix some issues related to new PHP versions

## [1.2.25] - 2021-05-07
* Add \Xmf\Module\Admin::renderNavigation() method

## [1.2.24] - 2021-03-26
* Fixes for PHP 5.3 compatibility

## [1.2.23] - 2021-02-16
* Additional fix in Debug for Kint 3.3

## [1.2.22] - 2021-02-14
* Fixes in Debug for Kint 3.3

## [1.2.21] - 2021-02-13
* Library updates
* XOOPS standardization
* Minor code cleanups

## [1.2.20] - 2020-08-18
* \Xmf\Module\Helper\AbstractHelper::serializeForHelperLog() fix logging of a resource type
* Unit test updates for latest version of Webmozart\Assert

## [1.2.19] - 2020-02-13
* \Xmf\Yaml::read() eliminate PHP warning if specified file does not exist

## [1.2.18] - 2019-12-02
* PHP 7.4 ready
* Fix error in Database\Table::loadTableFromYamlFile()
* Add Uuid::packAsBinary() and Uuid::unpackBinary() methods
* Add Module/Helper/GenericHelper::uploadPath() and uploadUrl() methods
* Add proxy support in IPAddress::fromRequest()

## [1.2.17] - 2019-03-27
* Docblock corrections

## [1.2.16] - 2018-11-29
* Fix database column quoting

## [1.2.15] - 2018-10-01
* Fix database column quoting for prefix indexes
* Add dirname() method to helper classes
* Changes Request::hasVar() default for $hash to 'default'

## [1.2.14] - 2018-03-31
* Add serialization to non-scalar log data
* Improved handling of custom key storage
* Add some unit testing
* Add roave/security-advisories requirement to catch security issues at build time
* Synchronization with XoopsCore

## [1.2.12] - 2017-11-12
* Updates the supporting Kint library to version 2.2

## [1.2.11] - 2017-11-12
* Adds support for UUID generation using the Xmf\Uuid class

## [1.2.10] - 2017-07-24
* Fixes issues in Xmf\Random appearing under PHP 7.1
* Xmf\Random will now avoid the mcrypt extension if at all possible, and use the native random_bytes() function in PHP 7+

## [1.2.9] - 2017-05-19
* Fixes issues in Xmf\Highlighter and Xmf\Metagen

## [1.2.8] - 2017-05-07
* Add a missing option in \Xmf\Module\Helper\Permission::checkPermission()

## [1.2.7] - 2017-04-29
* Fixes issue with Xmf\Metagen::generateSeoTitle

## [1.2.6] - 2017-04-18
* Fixes issues with Xmf\Request::MASK_ALLOW_HTML

## [1.2.5] - 2017-04-03
* Updates to kint-php/kint

## [1.2.4] - 2017-03-06
* Adds Xmf\Assert

## [1.2.3] - 2017-03-03
* Synchronizes some minor docblock changes

## [1.2.2] - 2017-02-25
* Corrects issues with Yaml:readWrapped()

## [1.2.0] - 2016-11-02
* Separates the stop word logic from MetaGen into a new StopWords class
* Deprecates MetaGen::checkStopWords()

## [1.1.4] - 2016-09-11
* Handle non-ascii text in Metagen::generateKeywords()

## [1.1.3] - 2016-08-13
* Fix XoopsRequest class not found in StripSlashesRecursive method

## [1.1.2] - 2016-08-07
* Fix Can't check isUserAdmin on Anonymous

## [1.1.1] - 2016-07-28
* firebase/php-jwt to 4.0.0
* Bump min PHP to 5.3.9 to allow symfony/yaml 2.8.*

## [1.1.0] - 2016-07-15
* Add Xmf\Database\Migrate class to provide schema synchronization capabilities for modules
* Bug fixes in Xmf\Database\Tables including option to disable automatic quoting of values in update() and insert()

## [1.0.2] - 2016-05-31
* Fix issues with file name validation in Xmf\Language::loadFile()
* Add method Request::hasVar($name, $hash) to determine if a variable name exists in hash

## [1.0.1] - 2016-03-30
* Remove @version from docblock, consistent with XoopsCore25

## [1.0.0] - 2016-03-28
* Fix minor typos
* Add version to changelog

## [1.0.0-RC1] - 2016-03-04
* Preparation for release in XOOPS 2.5.8

## [0.0.0] - 2016-02-09
* Convert to library instead of module
* Preparing for 2.5.8 inclusion
* Sync with 2.6 current state
