[Русская версия](README.ru.md)

# Enums

Enumerations in the `Eleanor\Enums` namespace.

`DateFormat` (`dateformat.php`) defines the output formats supported by the localization subsystem:

- `Time`, `Date`, `DateTime` — numeric output. When time is included, it includes seconds.
- `MonthYear` — localized month name, omitting the year for the current year.
- `TextDate`, `TextDateTime` — localized calendar dates.
- `HumanDate`, `HumanDateTime` — localized dates that may use relative day names, such as today or yesterday.

Textual and human-readable formats may omit the year for nearby dates. When they include a time, it is shown without seconds. Pass enum cases to [the date formatting helper](../classes/l10n/README.md#date-formatting).

See the [autoloading conventions](../README.md#autoloading) for file naming and symbol aliasing.
