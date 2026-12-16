[Русская версия](README.ru.md)

# Localization helpers

Language-specific helpers in the `Eleanor\Classes\L10n` namespace provide formatting logic that is independent of individual translation files.

## Date formatting

The `Eleanor\Classes\L10n::Date()` method selects a helper using the current value of `L10n::$code` and delegates date formatting to it.

```php
use Eleanor\Classes\L10n;
use Eleanor\Enums\DateFormat;

L10n::$code='en';
$date=L10n::Date('2026-12-16 12:30',DateFormat::TextDateTime);
```

Pass a Unix timestamp or a date/time string. A value of `0` or an empty string means the current date and time. If parsing fails, the method returns an empty string. See [DateFormat](../../enums/README.md) for the available output formats.

## Language-specific methods

Additional methods are called on the helper class itself, not through the common facade. For example, English and Russian use different pluralization signatures:

```php
use Eleanor\Classes\L10n\{En,Ru};

En::Plural(2,'item'); # items
Ru::Plural(21,'элемент','элемента','элементов'); # элемент
```

## Adding a language

1. Create a lowercase file named after the language code, for example `de.php`.
2. Declare a class in the `Eleanor\Classes\L10n` namespace, for example `De`. The class name and language code must match regardless of letter case, following the library's autoloading conventions.
3. Implement `Eleanor\Interfaces\L10n` with its required static `Date()` method.
4. Add any language-specific formatting methods as needed.
5. Set `Eleanor\Classes\L10n::$code` to select the new helper and provide the corresponding translation files.

See the existing [English](en.php) and [Russian](ru.php) implementations. Translation definitions are described in [l10n/](../../l10n/README.md).
