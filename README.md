[Русская версия](README.ru.md)

# Eleanor PHP Library

Modern PHP frameworks have gradually evolved into enormous ecosystems requiring installation procedures, server reconfiguration, routing layers, build pipelines, dependency graphs, and entire operational environments. For many projects this approach is unnecessarily heavyweight.

Eleanor PHP Library follows a different philosophy. The library is designed for developers who want lightweight, practical, transparent, framework-independent PHP code without hidden runtime magic or excessive abstraction layers.

No installation rituals.  
No mandatory router architecture.  
No framework-controlled application lifecycle.  
No dependency on complex server configuration.

Just download the library, connect it, and write PHP.

---

## Design principles

### 1. No installation required

The library works out of the box. Copy the files into your project and include `core.php`:

```php
require __DIR__.'/library/core.php';
```

Composer installation is optional:

```bash
composer require sunvas/eleanor-php-library
```

Both direct inclusion and Composer autoloading load `core.php`, which registers the library autoloader and global error and exception handlers.

---

### 2. Shared hosting friendly

The library is intentionally designed to work in traditional hosting environments without requiring:

- rewrite engine configuration;
- CLI bootstrap scripts;
- daemon processes;
- containers;
- privileged server access.

---

### 3. Lightweight architecture

The goal of the library is not to replace PHP with another abstraction language. Eleanor PHP Library assists development while keeping the resulting code readable and predictable.

No hidden dependency injection containers.  
No opaque lifecycle management.  
No deeply nested framework internals.

---

### 4. Built-in core features

The library already includes:

- template engine;
- cache engines;
- MySQLi-based database helper;
- localization subsystem;
- TOTP generation and verification;
- lazy object initialization;
- structured error logging;
- namespace-aware autoloading and symbol aliasing.

---

### 5. Delayed object creation

Objects may be initialized lazily. For example, a MySQL connection will not be established until it is actually required.

---

### 6. Structured error logging

The logging subsystem automatically organizes log files:

- similar errors are grouped together;
- oversized logs are compressed automatically when a supported compression extension is available.

---

## Philosophy

Eleanor PHP Library does not attempt to dictate how applications must be structured.

It is a toolbox rather than a framework.

The main objective is simple:

- keep PHP lightweight;
- keep architecture understandable;
- keep the source code readable.

No puzzles under the hood.

---

## Requirements

- PHP 8.6 or higher;
- `mysqli` for MySQL support;
- `memcached` (optional) for network caching. A file-based cache is available without it.

Code examples are available [here](https://github.com/Sunvas/eleanor-php-library-examples).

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
