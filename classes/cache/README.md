[Русская версия](README.ru.md)

# Cache Engines Directory

This directory contains cache engine adapters used by the Eleanor PHP Library. Each adapter wraps a concrete storage backend and exposes the shared `Eleanor\Interfaces\Cache` contract. The higher-level cache facade can then work with different engines through the same `Put()`, `Get()`, and `Delete()` methods.

## Namespace

All cache adapters in this directory belong to the `Eleanor\Classes\Cache` namespace. For example:

```php
namespace Eleanor\Classes\Cache;

class Serialized implements \Eleanor\Interfaces\Cache
{
    // ...
}
```

## Available Engines

`Eleanor\Classes\Cache` selects Memcached when the extension and adapter file are available and initialization succeeds; otherwise it uses the file-based engine.

The directory currently contains:

- `memcached.php` - adapter for the `Memcached` extension;
- `serialized.php` - file-based cache with serialized values;

## Required Interface

Every cache adapter must implement `Eleanor\Interfaces\Cache`. The interface requires three methods:

```php
function Put(string$k,mixed$v,int$ttl=86400):void;
function Get(string$k):mixed;
function Delete(string$k):void;
```

`Put()` stores a value by key. `Get()` retrieves a value by key. `Delete()` removes a value by key.

## Keys and TTL

Cache keys are strings. It is recommended to compose keys from logical tags, for example:

```text
module_section_item
```

The `$ttl` argument is the time-to-live in seconds. The default value is `86400` seconds; `0` means no time-based expiration. The cache manager treats `null` passed to `Put()` as a request to delete the entry.

## Cache Misses

All cache engines return `null` when a key is missing or cannot be read. A cached `false` value is returned as `false` and is not treated as a cache miss.

## Adding a New Engine

To add a new cache engine:

1. Create a lowercase file named after the engine, for example `redis.php`.
2. Declare a class in the `Eleanor\Classes\Cache` namespace, for example `Redis`.
3. Implement `Eleanor\Interfaces\Cache`.
4. Return the class name at the end of the file if required by the autoloader.
5. Update the engine selection logic in `../cache.php` if the new adapter should be selected automatically by the cache manager.

See the [autoloading conventions](../../README.md#autoloading).
