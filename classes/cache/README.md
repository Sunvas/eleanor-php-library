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

The cache manager accepts non-empty keys containing only ASCII letters, digits, dots, underscores and hyphens. Invalid keys result in an exception. Compose keys from logical tags, for example:

```text
module_section_item
```

The `$ttl` argument is the time-to-live in seconds. The default value is `86400` seconds; `0` means no time-based expiration. The cache manager treats `null` passed to `Put()` as a request to delete the entry. Pass `backup:true` to `Put()` with a null value or to `Delete()` to remove the optional JSON backup as well.

## Cache Misses

All cache engines return `null` when a key is missing or cannot be read. A cached `false` value is returned as `false` and is not treated as a cache miss.

## File storage and backups

The file-based engine replaces cache files atomically. Expiration is checked when reading an entry; expired files are treated as cache misses but are not automatically deleted. The file modification time encodes the expiration deadline (or the no-expiration marker); changing it externally changes how expiration is interpreted. Applications are responsible for cleaning up unused cache files.

Optional JSON backups maintained by the cache manager are also written atomically. Restore behavior is controlled by the `$ttl` argument of `Cache::Get()`: a negative value disables backup usage, zero restores and returns the backup without expiration, and a positive value restores the backup for that many seconds but returns `null`, allowing the caller to regenerate the cache. JSON backups do not preserve PHP object types. The serialized file engine also disables class instantiation when unserializing cached values; do not rely on object types being preserved across backends.

## Adding a New Engine

To add a new cache engine:

1. Create a lowercase file named after the engine, for example `redis.php`.
2. Declare a class in the `Eleanor\Classes\Cache` namespace, for example `Redis`.
3. Implement `Eleanor\Interfaces\Cache`.
4. Return the class name at the end of the file if required by the autoloader.
5. Update the engine selection logic in `../cache.php` if the new adapter should be selected automatically by the cache manager.

See the [autoloading conventions](../../README.md#autoloading).
