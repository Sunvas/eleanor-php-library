[Русская версия](README.ru.md)

# Abstract Classes

Reusable base classes in the `Eleanor\Abstracts` namespace.

- `Append` (`append.php`) — base for fluent string builders, used by `CLI` and `Template`. Direct invocation of the primary instance returns the requested fragment as a string. A fluent chain uses a cloned secondary instance that accumulates fragments; converting it to a string returns and clears the accumulator.
- `E` (`e.php`) — base for loggable exceptions, used by `Eleanor\Classes\E` and `EM`. Descendants implement `Log()` and `LogItem()`; the former selects a log target and entry identifier, while the latter builds the text entry and updates its structured data. The shared `LogWriter()` handles storage, grouping and compression.

See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
