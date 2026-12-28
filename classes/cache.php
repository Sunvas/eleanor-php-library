<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

use const Eleanor\DOMAIN;

/** Cache manager with automatic engine selection */
#[\Eleanor\CallSite]
class Cache extends \Eleanor\Basic
{
	/** @var string Path to the directory where backup values are stored, with trailing slash */
	readonly string $backup;

	/** @var \Eleanor\Interfaces\Cache Cache engine instance */
	readonly \Eleanor\Interfaces\Cache $Engine;

	/** @var JSON flags used for cache backup files */
	protected const int JSON=\JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

	/** @param ?string $path Path to the directory where cache files are stored.
	 *     If null, DOCUMENT_ROOT environment variable or current working directory is used, with /cache appended.
	 *     If empty, the system temporary directory is used.
	 * @throws E */
	function __construct(?string$path=null)
	{
		$path??=\rtrim(\getenv('DOCUMENT_ROOT') ?: \getcwd(),\DIRECTORY_SEPARATOR).'/cache';
		$path=$path ? \rtrim($path,\DIRECTORY_SEPARATOR) : \sys_get_temp_dir();

		# Recheck directory existence in case another process created it concurrently.
		if(!\is_dir($path) and !@\mkdir($path,0755,true) and !\is_dir($path) or !\is_writeable($path))
			throw new E('Cache folder is unreachable',E::SYSTEM,input:['path'=>$path]);

		$engines=__DIR__.'/cache/';
		$this->backup=$path.\DIRECTORY_SEPARATOR;

		if(\class_exists('\\Memcached',false) and \is_file($engines.'memcached.php'))
			try{
				$this->Engine=new Cache\Memcached(DOMAIN);
				return;
			}catch(E$E){
				$E->Log();
			}

		$this->Engine=new Cache\Serialized($this->backup);
	}

	/** Store a value by cache key. Passing null as $value removes the cache entry.
	 * Get() can restore the backup for other requests while the caller recomputes the value. Backup values are JSON-encoded. Object types are not preserved.
	 * @param string $key Cache key
	 * @param mixed $value Value to store
	 * @param int $ttl Time To Live in seconds. When set to 0, the cache entry never expires.
	 * @param bool $backup Whether to store a backup value to reduce the dog-pile effect.
	 *     If true, deleting the cache entry also deletes its backup.
	 *     If false, any existing backup remains intact.
	 * @throws E If the cache key is invalid */
	function Put(string$key,mixed$value=null,int$ttl=86400,bool$backup=false):void
	{
		if($value===null)
		{
			$this->Delete($key,$backup);
			return;
		}

		static::Sanitize($key);

		$this->Engine->Put($key,$value,$ttl);

		if(!$backup)
			return;

		$json=\json_encode($value,static::JSON);

		if($json===false)
		{
			new E('Unable to encode cache backup to JSON',E::SYSTEM,input:[
				'key'=>$key,
				'value'=>$value,
				'code'=>\json_last_error(),
			])->Log();

			return;
		}

		$f=$this->backup.$key.'.json';

		try{
			if(!Files::AtomicWrite($f,$json))
				new E('Unable to store cache backup',E::SYSTEM,file:$f,line:0)->Log();
		}catch(\StreamException$E){
			E::FromThrowable($E,input:['path'=>$f])->Log();
		}
	}

	/** Retrieve a value by cache key. On a cache miss, Get() can restore the JSON backup.
	 * @param string $key Cache key
	 * @param int $ttl Time To Live in seconds for the restored cache entry.
	 *  - <0 skips backup restoration and returns null.
	 *  - 0 restores the value without expiration and returns it.
	 *  - >0 restores the value for $ttl seconds but returns null to the current caller so it can recompute the value while other requests use the restored one (reducing the dog-pile effect).
	 * @return mixed Cached value, restored backup value, or null
	 * @throws E If the cache key is invalid */
	function Get(string$key,int$ttl=-1):mixed
	{
		static::Sanitize($key);

		$value=$this->Engine->Get($key);

		if($value!==null or $ttl<0)
			return $value;

		$f=$this->backup.$key.'.json';
		$json=@\file_get_contents($f);

		if($json===false)
			return null;

		$json=\json_decode($json,true);
		$code=\json_last_error();

		if($code!==\JSON_ERROR_NONE)
		{
			new E('Invalid cache backup',E::SYSTEM,file:$f,line:0,input:['code'=>$code])->Log();
			return null;
		}

		$this->Put($key,$json,$ttl);

		return $ttl>0 ? null : $json;
	}

	/** Remove value by cache key.
	 * @param string $key Cache key
	 * @param bool $backup Whether to remove the backup value too
	 * @throws E If the cache key is invalid */
	function Delete(string$key,bool$backup=false):void
	{
		static::Sanitize($key);

		$this->Engine->Delete($key);

		if(!$backup)
			return;

		$f=$this->backup.$key.'.json';

		if(\is_file($f) and !\unlink($f))
			new E('Unable to delete cache backup',E::SYSTEM,file:$f,line:0)->Log();
	}

	protected const string ALLOWED_CHARS='abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789._-';

	/** Validate the cache key.
	 * @param string $key Cache key
	 * @throws E */
	protected static function Sanitize(string$key):void
	{
		if($key==='' or \strspn($key,static::ALLOWED_CHARS)!==\strlen($key))
			throw new E('Invalid cache key',E::PHP,...\Eleanor\CallSite::Locate(),input:['key'=>$key]);
	}
}

# Not required here because the symbol name matches the filename and no alias is needed.
return Cache::class;