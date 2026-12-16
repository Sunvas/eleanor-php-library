[Русская версия](README.ru.md)

# Traits

Reusable traits in the `Eleanor\Traits` namespace.

`FL4E` (`fl4e.php`) lets exception classes override source file and line information through their constructor. It is intended for classes extending `\Exception`, particularly SPL exceptions. Its constructor accepts the message, code, previous exception and optional named `file` and `line` arguments, including coordinates unpacked from `CallSite::Locate()`.

See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
