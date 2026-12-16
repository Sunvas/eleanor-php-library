[Русская версия](README.ru.md)

# Eleanor PHP Library

Eleanor PHP Library is a lightweight, framework-independent PHP toolbox for readable and predictable applications. It provides practical tools without imposing an application architecture or requiring an entire framework ecosystem.

Just download the library, connect it, and write PHP.

## Design principles

- **No mandatory installation.** Direct inclusion is sufficient; Composer is optional.
- **Shared hosting friendly.** No mandatory rewrite rules, CLI bootstrap scripts, daemon processes, containers or privileged server access.
- **Lightweight architecture.** No hidden dependency injection containers, framework-controlled application lifecycle or unnecessary abstraction layers.

The library assists development rather than dictating how applications must be structured. No puzzles under the hood.

## Getting started

### Requirements

- PHP 8.6 or higher (a 64-bit PHP build is required for TOTP);
- `mysqli` for MySQL support;
- `memcached` for the optional Memcached engine. A file-based cache is available without it.

### Loading the library

Copy the library into your project and include `core.php`:

```php
require __DIR__.'/library/core.php';
```

Alternatively, use Composer:

```bash
composer require sunvas/eleanor-php-library
```

Both approaches load `core.php`, which registers the library autoloader and global error and exception handlers.

## Library components

The library provides a template engine, cache engines, MySQLi-based database access, localization, TOTP, HTTP response helpers, URI handling, file operations and terminal output.

## Autoloading

The autoloader registered by `core.php` handles symbols under the `Eleanor` namespace. It supports classes, abstract classes, interfaces, enums and traits. Namespace levels map to subdirectories; file names must be lowercase. For example, `Eleanor\Classes\Test\SomeFeature` is resolved by checking these paths relative to the library root:

```text
classes/test/somefeature.php
classes/test/some-feature.php
```

The lowercase form is checked first; the kebab-case form is derived from lowercase-to-uppercase transitions in the requested name.

In the context of autoloading, a symbol refers to a class, interface, trait, or enumeration.

The file may declare the requested symbol directly. If it declares or loads a different symbol instead, it must return that symbol's fully qualified name, allowing the autoloader to create an alias. The target symbol must already be loaded when the file returns.

```php
<?php
namespace Vendor\Package;

class SomeFeature {}

return SomeFeature::class;
```

A `return` statement is optional when the requested symbol is already defined. A missing symbol in the handled namespace results in an exception rather than a silent lookup failure.

## Delayed object creation

`Eleanor\Assign` delays both class autoloading and object creation until the target is actually used. For example, the MySQL helper need not be loaded and a database connection need not be established if the application never uses it. Unlike PHP's native lazy objects, `Assign` does not require the target class to be loaded in advance.

```php
use Eleanor\Assign;

Assign::Bind($Service,fn()=>new Service());
$Service->Run();
```

After initialization, the bound variable contains the actual object rather than the proxy. Property reads, writes, `isset()` and `unset()`, method calls, object invocation and `ArrayAccess` operations are forwarded to the target.

The proxy's own accessible members take precedence over members of the same name on the target. Reference access to properties falls back to value access on `Error`; a failing getter may therefore be evaluated twice.

## Structured error logging

The global handlers process selected PHP errors and uncaught exceptions. The built-in BSOD handler renders diagnostic output in HTML, JSON, plain text or CLI format. The logging subsystem automatically groups similar errors and compresses oversized logs when a supported compression extension is available.

`Eleanor\Library` provides runtime settings, including the log directory and filters for selecting errors and exceptions. By default, logs are stored in `logs/` under the document root (or the working directory when the document root is unavailable). Web access to this directory should be restricted.

`Eleanor\Classes\E::FromThrowable()` converts a throwable into a library exception, preserving its message, source file, line and the original throwable as the previous exception. The original exception code is added to the input data unless a non-null value for the `code` key is supplied. This allows failures to be logged using the library’s structured format without losing their original diagnostic details.

### Diagnostic call sites (`CallSite`)

`Eleanor\CallSite` locates the external call site rather than an internal line where an error is detected. Mark classes, methods or named functions with `#[CallSite]` to skip call sites inside them. The search starts at the call site of the function or method that invokes `Locate()`.

```php
use Eleanor\CallSite;

function Read():array
{
	return CallSite::Locate();
}

#[CallSite]
function Load():array
{
	return Read();
}

$site=Load(); # Coordinates of this call
```

`Locate()` returns an array with `file` and `line` keys, suitable for unpacking into an exception constructor that accepts those named arguments, or an empty array if no coordinates are available.

- The attribute of the method reported by the stack frame takes precedence over class attributes.
- Class attributes apply to descendants; the nearest class with the attribute takes precedence.
- `#[CallSite(skip:false)]` marks a method, class or function as non-transparent, overriding inherited class settings where applicable.
- `CallSite::Locate(skip:false)` ignores attributes and returns the nearest available caller coordinates.

For static calls, class lookup starts at the class reported by the stack frame. PHP does not expose the late-static-bound class in every such frame. Attributes on closures are not inspected.

## Documentation

- [Classes](classes/README.md) — general-purpose tools.
- [Abstract classes](abstracts/README.md) — shared implementations.
- [Interfaces](interfaces/README.md) — component contracts.
- [Enumerations](enums/README.md) — predefined values.
- [Traits](traits/README.md) — reusable behavior.
- [Localization files](l10n/README.md) — translation definitions and conventions.

Practical usage examples are available in the [examples repository](https://github.com/Sunvas/eleanor-php-library-examples).
