[Русская версия](README.ru.md)

# Classes

General-purpose tools in the `Eleanor\Classes` namespace.

| Class | Purpose |
| --- | --- |
| `Cache` | Automatic cache engine selection and optional JSON backups |
| `CLI` | Fluent ANSI terminal output |
| `E` | General-purpose exceptions and logging |
| `EM` | MySQL exceptions and query logging on failure |
| `Files` | File locking, copying, deletion and in-place stream replacement |
| `L10n` | Loading translation files and formatting localized dates |
| `MySQL` | MySQLi-based database access and SQL helpers |
| `Output` | HTTP response headers, ETags, CSP nonces and resource hints |
| `Template` | Rendering templates from directories, arrays and objects |
| `TOTP` | HMAC-SHA256 time-based one-time passwords and enrollment URIs |
| `Uri` | Relative URIs, clean paths and query strings |

Subdirectories contain [cache engines](cache/README.md) and [language-specific localization helpers](l10n/README.md).


See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
