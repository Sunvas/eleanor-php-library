<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

/** Collection of functions for working with files */
class Files extends \Eleanor\Basic
{
	/** Open the file and lock it using stream exception mode.
	 * @param string $path Path to the file
	 * @param string $mode fopen mode
	 * @param int $lock Lock mode, default is exclusive
	 * @return resource|false
	 * @throws \StreamException */
	static function LockFile(string$path,string$mode='c',int$lock=\LOCK_EX):mixed
	{
		$context=\stream_context_create([
			'stream'=>[
				'error_mode'=>\StreamErrorMode::Exception,
			],
		]);
		$fh=\fopen($path,$mode,false,$context);

		if($fh===false)
			return false;

		$locked=false;

		try{
			$locked=\flock($fh,$lock);
		}finally{
			if(!$locked)
				\fclose($fh);
		}

		return $locked ? $fh : false;
	}

	/** Atomically replace a local file, optionally setting its modification time.
	 * Existing file permissions and ownership are not preserved.
	 * @throws \StreamException */
	static function AtomicWrite(string$path,string$data,?int$mtime=null):bool
	{
		# Avoid tempnam(), which may fall back to the system temporary directory and compromise atomic replacement.
		$tmp=\dirname($path).\DIRECTORY_SEPARATOR.'.'.\bin2hex(\random_bytes(5)).'.tmp';

		$context=\stream_context_create([
			'stream'=>[
				'error_mode'=>\StreamErrorMode::Exception,
			],
		]);

		$fh=\fopen($tmp,'xb',false,$context);

		if($fh===false)
			return false;

		$r=false;

		try
		{
			try{
				if(\fwrite($fh,$data)!==\strlen($data) or !\fflush($fh))
					return false;
			}finally{
				$closed=\fclose($fh);
			}

			return $r=$closed
				&& ($mtime===null || @\touch($tmp,$mtime))
				&& @\rename($tmp,$path);
		}finally{
			if(!$r)
				@\unlink($tmp);
		}
	}

	/** Copy file or directory
	 * @param string $source
	 * @param string $destination
	 * @return bool */
	static function Copy(string$source,string$destination):bool
	{
		$dest_dir=\dirname($destination);
		$mk_dest_dir=fn()=>\is_dir($dest_dir) || \mkdir($dest_dir,0755,true);

		if(\is_link($source))
		{
			$target=\readlink($source);
			return $target!==false && $mk_dest_dir() && \symlink($target,$destination);
		}

		if(\is_file($source))
			return $mk_dest_dir() && \copy($source,$destination);

		if(!\is_dir($source) or !\is_readable($source) or !$mk_dest_dir())
			return false;

		$source=\realpath($source);
		$dest_dir=\realpath($dest_dir);

		if($source===false or $dest_dir===false)
			return false;

		$destination=\realpath($destination) ?: $dest_dir.\DIRECTORY_SEPARATOR.\basename($destination);

		# Prevention copying directory into itself
		if($source==$destination or \str_starts_with($destination,\rtrim($source,\DIRECTORY_SEPARATOR).\DIRECTORY_SEPARATOR))
			return false;

		if(!\is_dir($destination) and !\mkdir($destination,0755,true))
			return false;

		$entries=\scandir($source);

		if($entries===false)
			return false;

		return \array_diff($entries,['.','..'])
			|> \array_all(?,fn($entry)=>static::Copy($source.\DIRECTORY_SEPARATOR.$entry,$destination.\DIRECTORY_SEPARATOR.$entry));
	}

	/** Recursively delete a file or directory, or unlink a symbolic link.
	 * Existing files and directories must be specified using canonical absolute paths.
	 * @param string $path Path to the file or directory
	 * @return bool True on success or if the path does not exist
	 * @throws E If the path is not canonical */
	static function Delete(string$path):bool
	{
		$path=\rtrim($path,\DIRECTORY_SEPARATOR);

		if(\is_link($path))
			return \unlink($path);

		$real=\realpath($path);

		if($real!==$path)
			return $real===false ?: throw new E('Non-canonical path is not allowed',E::PHP,...\Eleanor\CallSite::Locate());

		if(\is_dir($path))
		{
			$entries=\array_diff(\scandir($path) ?: [],['.','..']);
			$empty=\array_all($entries,fn($entry)=>static::Delete($path.\DIRECTORY_SEPARATOR.$entry));

			return $empty && \rmdir($path);
		}

		# If symlink is broken, file_exists can't identify it
		return !\file_exists($path) || \unlink($path);
	}

	/** Ideological copy of \substr_replace, but for files.
	 * @param resource $stream File resource pointer, returned by \fopen. File should be open in rb+ mode!
	 * Mode a (appending to file) is NOT supported by PHP.
	 * @param string $replace
	 * @param int $offset
	 * @param int $length
	 * @param int $buf Size of reading-writing buffer
	 * @return int|null Difference in bytes or NULL if $stream is not a resource or $length===0 and $replace==='' */
	static function FReplace($stream,string$replace,int$offset,int$length=0,int$buf=4096):?int
	{
		$len=\strlen($replace);

		if(!\is_resource($stream) or $offset<0 or $length<0 or $buf<=0 or $len==0 and $length==0)
			return null;

		$stat=\fstat($stream);

		if($stat===false)
			return null;

		$size=$stat['size'];
		$offset=\min($offset,$size);
		$length=\min($length,$size-$offset);
		$diff=$len-$length;

		if($diff>0)
		{
			# Move the remaining data backwards
			$start=$offset+$length;

			for($end=$size; $end>$start; $end=$i)
			{
				$i=\max($start,$end-$buf);
				$chunk=$end-$i;

				if(\fseek($stream,$i)!==0)
					return null;

				$data=\fread($stream,$chunk);

				if($data===false or \strlen($data)!==$chunk or \fseek($stream,$i+$diff)!==0)
					return null;

				if(\fwrite($stream,$data)!==$chunk)
					return null;
			}
		}
		elseif($diff<0)
		{
			# Move the remaining data forwards
			for($i=$offset+$length; $i<$size; $i+=$chunk)
			{
				$chunk=\min($buf,$size-$i);

				if(\fseek($stream,$i)!==0)
					return null;

				$data=\fread($stream,$chunk);

				if($data===false or \strlen($data)!==$chunk or \fseek($stream,$i+$diff)!==0)
					return null;

				if(\fwrite($stream,$data)!==$chunk)
					return null;
			}

			if(!\ftruncate($stream,$size+$diff))
				return null;
		}

		if($len>0 and (\fseek($stream,$offset)!==0 or \fwrite($stream,$replace)!==$len))
			return null;

		return $diff;
	}
}

# Not required here because class name matches filename
return Files::class;