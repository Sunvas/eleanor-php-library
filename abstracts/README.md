[Русская версия](README.ru.md)

# Abstract Classes

Reusable base classes in the `Eleanor\Abstracts` namespace.

- `Append` (`append.php`) — base for fluent string builders. Fluent chains use secondary instances; conversion to a string returns and clears accumulated output. Used by `CLI` and `Template`.
- `E` (`e.php`) — base for loggable exceptions, with shared log writing, grouping and compression of oversized logs. Used by `Eleanor\Classes\E` and `EM`.


See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
