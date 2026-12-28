<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Interfaces;

use Eleanor\Enums\DateFormat;

/** Interface for localization helpers */
interface L10n
{
	/** Format date/time for human-readable localized output.
	 * @param int|string $d Date/time string accepted by strtotime(), Unix timestamp, or 0/'' for current date
	 * @param DateFormat $f Output format
	 * @return string Localized date/time, or an empty string if parsing fails */
	static function Date(int|string$d,DateFormat$f):string;
}

# Not required here because the symbol name matches the filename and no alias is needed.
return L10n::class;