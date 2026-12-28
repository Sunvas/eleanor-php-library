<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes\Cache;

use Eleanor\Classes\{E, Files};
use const Eleanor\BASE_TIME;

/** Cache engine based on files with serialized content */
class Serialized implements \Eleanor\Interfaces\Cache
{
	/** @param string $path Path to the directory where cache files will be stored, with trailing slash */
	function __construct(readonly string$path){}

	/** Store value by cache key
	 * @param string $k Already sanitized cache key
	 * @param mixed $v Value to store
	 * @param int $ttl Time To Live in seconds. When set to 0, the cache never expires */
	function Put(string$k,mixed$v,int$ttl=86400):void
	{
		# A trailing space marks raw strings so Get() can distinguish the string 'b:0;' from serialized false.
		$v=\is_string($v) ? $v.' ' : \serialize($v);

		$f=$this->path.$k.'.s';
		$ttl=$ttl>0 ? \time()+$ttl : BASE_TIME;

		try{
			if(!Files::AtomicWrite($f,$v,$ttl))
				new E('Unable to store cache file',E::SYSTEM,file:$f,line:0)->Log();
		}catch(\StreamException$E){
			E::FromThrowable($E,input:['path'=>$f])->Log();
		}
	}

	/** Retrieve value by cache key
	 * @param string $k Already sanitized cache key
	 * @return mixed Cached value, or null when the key is missing, expired, or unreadable */
	function Get(string$k):mixed
	{
		$f=$this->path.$k.'.s';
		$fh=@\fopen($f,'rb');

		if($fh===false)
			return null;

		try{
			$stat=@\fstat($fh);

			if($stat===false)
				return null;

			$mtime=$stat['mtime'];

			if($mtime!==BASE_TIME and $mtime<\time())
				return null;

			$s=@\stream_get_contents($fh);
		}finally{
			\fclose($fh);
		}

		if($s!==false)
		{
			if(\str_ends_with($s,' '))
				return \substr($s,0,-1);

			$v=@\unserialize($s,['allowed_classes'=>false]);

			if($v!==false or $s==='b:0;')
				return $v;
		}

		new E('Unable to load cache file',E::SYSTEM,file:$f,line:0)->Log();
		return null;
	}

	/** Remove value by cache key
	 * @param string $k Already sanitized cache key */
	function Delete(string$k):void
	{
		$f=$this->path.$k.'.s';

		if(\is_file($f) and !\unlink($f))
			new E('Unable to delete cache file',E::SYSTEM,file:$f,line:0)->Log();
	}
}

return Serialized::class;