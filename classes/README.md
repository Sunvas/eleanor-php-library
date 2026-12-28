[Русская версия](README.ru.md)

# Classes

General-purpose tools in the `Eleanor\Classes` namespace.

| Class | Purpose |
| --- | --- |
| `Cache` | Automatic cache engine selection and optional JSON backups |
| `CLI` | Fluent ANSI terminal output |
| `E` | General-purpose exceptions and logging |
| `EM` | MySQL exceptions and query logging on failure |
| `Files` | File locking, atomic writes, copying, deletion and in-place stream replacement |
| `L10n` | Loading translation files and formatting localized dates |
| `MySQL` | MySQLi-based database access and SQL helpers |
| `Output` | HTTP response headers, ETags, CSP nonces and resource hints |
| `Template` | Rendering templates from directories, arrays and objects |
| `TOTP` | HMAC-SHA256 time-based one-time passwords and enrollment URIs |
| `Uri` | Relative URIs, clean paths and query strings |

Subdirectories contain [cache engines](cache/README.md) and [language-specific localization helpers](l10n/README.md).

## Template sources

The `Template` constructor accepts a path or a list of sources. A source may be a directory, an array of templates, an object with public template methods, or a PHP file returning an array or object.

To register a single template collection (array or object), wrap it in a list when calling the constructor. Additional sources can be registered directly via `$T[]`.

```php
use Eleanor\Classes\Template;

$templates=['Hello'=>fn(string$name)=>"Hello, $name!"];
$T=new Template([$templates]);

echo $T('Hello',name:'Ada'); # Hello, Ada!
```

Directories are scanned and collection files executed at registration time, so exceptions thrown during loading can be handled by the registering code. Individual template files in directories are executed only when requested.

The most recently registered source has the highest lookup priority. If a template is missing or returns `null`, the search continues with the next source. Template names are case-sensitive for all source types.

## TOTP verification

`TOTP::Verify()` returns the matching time-step counter relative to `\Eleanor\BASE_TIME`, or `null` if verification fails. Test the result with `===null`, rather than comparing it with a boolean. Both verification and enrollment URI generation clamp code length to 6–8 digits.

The library does not track previously accepted codes. To prevent replay, the application must store the last accepted counter for the secret and atomically accept only a newer counter. Keep the reference epoch and time step consistent with stored counters.

## File operations

`Files::LockFile()` uses stream exception mode. Depending on the failure, it may throw a `StreamException` or return `false`.

`Files::AtomicWrite()` replaces a local file through a temporary file in the same directory. It can optionally set the new file's modification time. Existing ownership and permissions are not preserved.

## MySQL

`MySQL::Insert()` returns an `int` or `string` insert ID. `MySQL::Execute()` expects a result set by default; use `result:false` for statements that do not return one. The returned statement must then be closed by the caller.

See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
