[Русская версия](README.ru.md)

# Localization files

Localization files are executable PHP definitions that return an array. Use strings for fixed messages and closures for messages that need arguments, formatting or language-specific grammar.

## Naming and loading

Name files after the component and language code, for example `profile-en.php` and `profile-ru.php`. If no component name is needed, use `en.php`, `ru.php`, and so on.

Example `profile-en.php`:

```php
<?php
use Eleanor\Classes\L10n\En;

return [
	'title'=>'User profile',
	'items'=>fn(int$count)=>$count===0 ? 'No items' : $count.' '.En::Plural($count,'item'),
];
```

A corresponding translation for another language should expose the same keys.

```php
use Eleanor\Classes\L10n;

L10n::$code='en';
$L=new L10n('profile',__DIR__.'/l10n/');

echo $L['title'];
echo ($L['items'])(5); # 5 items
```

The constructor uses the current language code to select the file. The optional source directory must end with a slash; by default, the library's own `l10n/` directory is used. Pass an empty component name to load a language-only file, for example `new L10n('',__DIR__.'/l10n/')`.

A missing file, a file that does not return an array, or a missing translation key results in an exception. The loader does not automatically substitute another language.

## Why translations are programmable

PHP closures allow translations to express reusable formatting and grammar logic directly. For example, a sentence containing quantities of apples and oranges can format each noun according to its own count, handle the absence of both, and use natural language appropriate to the selected locale.

Translation files are executed as PHP code; load them only from trusted sources. Use [language-specific helpers](../classes/l10n/README.md) for common operations such as date formatting and plural word forms.
