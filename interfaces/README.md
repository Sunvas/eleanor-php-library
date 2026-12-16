[Русская версия](README.ru.md)

# Interfaces

Shared contracts in the `Eleanor\Interfaces` namespace.

- `Cache` (`cache.php`) — `Put()`, `Get()` and `Delete()` for cache engines. `Get()` returns `null` for missing, expired or unreadable entries.
- `L10n` (`l10n.php`) — localized date formatting via `Date()`, using `Eleanor\Enums\DateFormat`. Returns an empty string if the input date cannot be parsed.
- `Loggable` (`loggable.php`) — `Log()` for objects that can write their own log entries. Logging may be disabled.

The source files define the method signatures and contracts.

See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
