<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Abstracts;

use Eleanor\Classes\Files,
	Eleanor\Interfaces\Loggable;

/** Base class for library exceptions with built-in logging support. */
abstract class E extends \Exception implements Loggable
{
	const int
		/** Maximum log file size before automatic compression */
		SIZE_TO_COMPRESS=2097152,# 2 MB

		/** Chunk size used during log file compression */
		CHUNK_SIZE=1024*128;# 128 KB

	/** String representation */
	function __toString():string
	{
		return $this->message;
	}

	/** Write exception information to logs */
	abstract function Log():void;

	/** Build textual log entry for this exception.
	 * @param array $data Accumulated exception data
	 * @return string Formatted log entry */
	abstract protected function LogItem(array&$data):string;

	/** Append a new log entry or update an existing entry with the same ID in place.
	 *  - *.log   Human-readable exception log
	 *  - *.json  Index mapping each entry ID to its byte offset, byte length and accumulated data
	 *  - *.lock  Exclusive lock protecting both the log and its index during updates and rotation
	 * @param string $path Log file path without extension
	 * @param string $id Identifier used to group repeated occurrences into a single log entry */
	protected function LogWriter(string$path,string$id):void
	{
		$dir=\dirname($path);

		# Recheck directory existence in case another process created it concurrently.
		if(!\is_dir($dir) and !@\mkdir($dir,0755,true) and !\is_dir($dir))
		{
			@\error_log("Directory $dir is write-protected!");
			return;
		}

		$path2log=$path.'.log';
		$path2json=$path.'.json';
		$path2lock=$path.'.lock';

		try
		{
			$flh=Files::LockFile($path2lock);

			if($flh===false)
				return;

			try
			{
				\clearstatcache();
				$is_log=\is_file($path2log);
				$is_json=$is_log && \is_file($path2json);

				if($is_log and !\is_writable($path2log) or !$is_log and !\is_writable($dir))
				{
					@\error_log("File $path2log is write-protected!");
					return;
				}

				$size=$is_log ? @\filesize($path2log) : 0;

				if($size===false)
				{
					@\error_log('Unable to get log size '.$path2log);
					return;
				}

				# Compressing oversized .log files and removing related .json metadata. Oversized logs are assumed to be inactive.
				if($size>static::SIZE_TO_COMPRESS)
				{
					$archive=\substr_replace($path2log,\date('_Y-m-d_H-i-s'),\strrpos($path2log,'.'),0);

					if(static::CompressFile($path2log,$archive) and @\unlink($path2log))
					{
						if($is_json and !@\unlink($path2json))
						{
							@\error_log('Unable to remove log index '.$path2json);
							return;
						}

						$is_json=false;
						$size=0;
					}
				}

				$json=$is_json ? \json_decode((string)@\file_get_contents($path2json),true) : [];

				if(!\is_array($json))
				{
					$salt=\bin2hex(\random_bytes(3));
					@\rename($path2json,$path.".$salt.corrupt");
					$json=[];
				}

				$exists=isset($json[$id][0],$json[$id][1],$json[$id][2])
					&& \is_int($json[$id][0]) # Offset
					&& \is_int($json[$id][1]) # Length
					&& \is_array($json[$id][2]) # Data
					&& \min($json[$id][0],$json[$id][1])>=0;

				# Check if the entry fits into the existing log file
				if($exists)
				{
					[$offset,$length]=$json[$id];

					if($length>$size-$offset)
					{
						unset($json[$id]);
						$exists=false;
					}
				}

				$data=$exists ? $json[$id][2] : [];
				$item=$this->LogItem($data).\PHP_EOL;
				$fh=Files::LockFile($path2log,$exists ? 'r+' : 'a');

				if($fh===false)
					return;

				$indexed=false;

				try
				{
					try
					{
						if($exists)
						{
							$diff=Files::FReplace($fh,$item,$offset,$length);

							if($diff===null)
								return;

							$length+=$diff;

							# Moving offsets of all entries after the affected one
							foreach($json as &$v)
								if(\is_int($v[0] ?? null) and $v[0]>$offset)
									$v[0]+=$diff;

							unset($v);
						}
						else
						{
							$offset=$size;
							$length=\strlen($item);
							$item.=\PHP_EOL.\PHP_EOL;

							if(\fwrite($fh,$item)!==\strlen($item))
								return;
						}

						if(!\fflush($fh))
							return;
					}finally{
						$closed=\fclose($fh);
					}

					if(!$closed)
						return;

					$json[$id]=[$offset,$length,$data];
					$json=\json_encode($json,\JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
					$indexed=$json!==false && @\file_put_contents($path2json,$json,\LOCK_EX)===\strlen($json);

					if(!$indexed)
						@\error_log('Unable to update log index '.$path2json);
				}finally{
					# Discard potentially invalid offsets before releasing the outer lock.
					if(!$indexed and \is_file($path2json) and !@\unlink($path2json))
						@\error_log('Unable to remove invalid log index '.$path2json);
				}
			}finally{
				\fclose($flh);
			}
		}catch(\StreamException$E){
			# Use PHP's own error log to avoid recursive logging.
			@\error_log("Unable to write log $path: ".$E->getMessage()." in ".$E->getFile().':'.$E->getLine());
		}
	}

	/** Compress log file to reduce disk usage.
	 * @param string $source Source file path
	 * @param string $dest Destination file path
	 * @return bool */
	static function CompressFile(string$source,string$dest):bool
	{
		if(!\is_file($source) or !\is_writable(\dirname($dest)))
			return false;

		if(\function_exists('bzopen'))
		{
			$dest.='.bz2';
			$mode='w';
			$open=\bzopen(...);
			$write=\bzwrite(...);
			$close=\bzclose(...);
		}
		elseif(\function_exists('gzopen'))
		{
			$dest.='.gz';
			$mode='w9';
			$open=\gzopen(...);
			$write=\gzwrite(...);
			$close=\gzclose(...);
		}
		else
			return false;

		$made=false;
		$r=false;

		try
		{
			$fh=Files::LockFile($source,'r',\LOCK_SH | \LOCK_NB);

			if($fh===false)
				return false;

			try
			{
				$h=\is_file($dest) ? false : @$open($dest,$mode);

				if($h===false)
					return false;

				$made=true;

				try{
					while(!\feof($fh))
					{
						$chunk=\fread($fh,static::CHUNK_SIZE);

						if($chunk===false or $chunk==='' and !\feof($fh))
							return false;

						if($chunk!=='' and @$write($h,$chunk)!==\strlen($chunk))
							return false;
					}
				}finally{
					$closed=@$close($h);
				}
			}finally{
				$src_ok=\fclose($fh);
			}

			return $r=$closed && $src_ok;
		}catch(\StreamException$E){
			# This method can be called while a log is locked.
			@\error_log("Unable to compress log $source: ".$E->getMessage()." in ".$E->getFile().':'.$E->getLine());
			return false;
		}finally{
			if($made and !$r)
				@\unlink($dest);
		}
	}
}

# Not required here because the symbol name matches the filename and no alias is needed.
return E::class;