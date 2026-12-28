<?php # Eleanor PHP Library © 2026 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

/** Lightweight TOTP helper based on HMAC-SHA256.
 * The recommended size of a secret is 32 bytes (256 bits), can be generated via random_bytes(32). */
class TOTP extends \Eleanor\Basic
{
	const string
		ALGO='sha256',
		ALPHABET='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/** Generate a TOTP code for the current or specified time.
	 * @param string $secret Raw secret bytes
	 * @param ?int $time Unix timestamp, or null for the current time
	 * @param int $digits Number of digits in the generated code. Use 6–8 digits to match Verify() and URI().
	 * @param int $step Positive time step in seconds
	 * @return string TOTP code padded with leading zeros
	 * @throws \DivisionByZeroError If $step is 0 */
	static function Code(string$secret,?int$time=null,int$digits=6,int$step=30):string
	{
		$time??=\time();
		$counter=\intdiv($time,$step);

		# 64-bit counter in network byte order
		$binary=\pack('J',$counter);

		$hash=\hash_hmac(static::ALGO,$binary,$secret,true);
		$offset=\ord($hash[-1]) & 0x0F;

		$value=\unpack('N',$hash,$offset)[1] & 0x7FFFFFFF;

		return \str_pad((string)($value % (10 ** $digits)),$digits,'0',\STR_PAD_LEFT);
	}

	/** Verify a TOTP code, checking time steps from newest to oldest.
	 * The caller is responsible for tracking previously accepted counters to prevent replay.
	 * @param string $secret Raw secret bytes
	 * @param string $code Code entered by the user, including any leading zeros
	 * @param int $digits Number of digits in the generated code, clamped to 6–8
	 * @param int $step Positive time step in seconds
	 * @param int $window Number of time steps to check on each side of the current step. Zero checks only the current step.
	 * @return ?int Matching time-step counter relative to \Eleanor\BASE_TIME, or null if verification fails.
	 * @throws \DivisionByZeroError If $step is 0 */
	static function Verify(string$secret,string$code,int$digits=6,int$step=30,int$window=1):?int
	{
		$counter=\intdiv(\time(),$step);
		$digits=\clamp($digits,6,8);

		for($i=$window;$i>=-$window;$i--)
		{
			$c=$counter+$i;

			if(\hash_equals(static::Code($secret,$c*$step,$digits,$step),$code))
				return $c-\intdiv(\Eleanor\BASE_TIME,$step);
		}

		return null;
	}

	/** Generate an otpauth URI for a QR code.
	 * @param string $issuer Site or application name
	 * @param string $account User login or account label
	 * @param string $secret Raw secret bytes, e.g. the result of random_bytes(32)
	 * @param int $digits Number of digits in the generated code, clamped to 6–8
	 * @param int $step Positive time step in seconds
	 * @return string otpauth URI containing the Base32-encoded secret */
	static function URI(string$issuer,string$account,string$secret,int$digits=6,int$step=30):string
	{
		$acc=\rawurlencode($issuer.':'.$account);
		$issuer=\rawurlencode($issuer);
		$algo=\strtoupper(static::ALGO);
		$secret=static::Base32Encode($secret);
		$digits=\clamp($digits,6,8);

		return "otpauth://totp/$acc?secret=$secret&issuer=$issuer&algorithm=$algo&digits=$digits&period=".$step;
	}

	protected static function Base32Encode(string$data):string
	{
		$bits=$result='';

		foreach(\unpack('C*',$data) as $byte)
			$bits.=\str_pad(\decbin($byte),8,'0',\STR_PAD_LEFT);

		foreach(\str_split($bits,5) as $chunk)
		{
			if(\strlen($chunk)<5)
				$chunk=\str_pad($chunk,5,'0');

			$result.=static::ALPHABET[\bindec($chunk)];
		}

		return $result;
	}
}

# Not required here because the symbol name matches the filename and no alias is needed.
return TOTP::class;