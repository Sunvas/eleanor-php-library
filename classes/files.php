<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

use function Eleanor\BugFileLine;

/** Collection of functions for working with files */
class Files extends \Eleanor\Basic
{
	/** Open the file and lock it
	 * @param string $path Path to the file
	 * @param string $mode fopen mode
	 * @param int $lock Lock mode, default is exclusive
	 * @return resource|false */
	static function LockFile(string$path,string$mode='c',int$lock=\LOCK_EX):mixed
	{
		$context=\stream_context_create([
			'stream'=>[
				'error_mode'=>\StreamErrorMode::Silent,
			],
		]);
		$fh=\fopen($path,$mode,false,$context);

		if($fh===false)
		{
			static::LogStreamErrors($path);
			return false;
		}

		if(!\flock($fh,$lock))
		{
			\fclose($fh);
			return false;
		}

		return $fh;
	}

	/** Log all stored stream errors as system errors. Call immediately after a failed stream operation that stores errors.
	 * @param string $f File path associated with the failed operation
	 * @param bool $clear Whether to clear the stored stream errors after retrieving them */
	static function LogStreamErrors(string$f,bool$clear=true):void
	{
		$errors=\stream_last_errors();

		if($clear)
			\stream_clear_errors();

		foreach ($errors as $error)
		    new E($error->message,E::SYSTEM,file:$f,line:0)->Log();
	}

	/** Copy file or directory
	 * @param string $source
	 * @param string $destination
	 * @return bool */
	static function Copy(string$source,string$destination):bool
	{
		$dest_dir=\dirname($destination);
		$mk_dest_dir=fn()=>\is_dir($dest_dir) || \mkdir($dest_dir,0755,true);
		$real_dest=fn()=>\realpath($dest_dir).\DIRECTORY_SEPARATOR.\basename($destination);

		if(\is_link($source))
		{
			$target=\readlink($source);
			return $target!==false && $mk_dest_dir() && \symlink($target,$real_dest());
		}

		if(\is_file($source))
			return $mk_dest_dir() && \copy($source,$real_dest());

		if(!\is_dir($source) or !\is_readable($source) or !$mk_dest_dir())
			return false;

		$source=\realpath($source);
		$destination=$real_dest();

		# Prevention copying directory into itself
		if($source===false or $source==$destination or \str_starts_with($destination,$source.\DIRECTORY_SEPARATOR))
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
			return $real===false ?: throw new E('Non-canonical path is not allowed',E::PHP,...BugFileLine());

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

		$size=\fstat($stream)['size'] ?? 0;
		$length=\clamp($size-$offset,0,$length);
		$diff=$len-$length;

		if($diff==0 and $offset<$size)
		{
			\fseek($stream,$offset);

			if(\fwrite($stream,$replace)!==\strlen($replace))
				return null;
		}
		elseif($offset>=$size)
		{
			\fseek($stream,0,SEEK_END);

			if(\fwrite($stream,$replace)!==\strlen($replace))
				return null;

			$diff=$len;
		}
		else
		{
			# If replacement is longer than removed fragment
			if($diff>0)
			{
				$start=$offset+$length;
				$end=$size;

				while($end>$start)
				{
					$i=\max($start,$end-$buf);

					\fseek($stream,$i);
					$data=\fread($stream,$end-$i);

					if($data===false)
						return null;

					\fseek($stream,$i+$diff);

					if(\fwrite($stream,$data)!==\strlen($data))
						return null;

					$end=$i;
				}
			}
			else
			{
				for($i=$offset+$length; $i<$size; $i+=$buf)
				{
					\fseek($stream,$i);
					$data=\fread($stream,\min($buf,$size-$i));
					\fseek($stream,$i+$diff);

					if($data===false or \fwrite($stream,$data)!==\strlen($data))
						return null;
				}

				if(!\ftruncate($stream,$size+$diff))
					return null;
			}

			if($len>0)
			{
				\fseek($stream,$offset);

				if(\fwrite($stream,$replace)!==\strlen($replace))
					return null;
			}
		}

		return $diff;
	}
}

# Not required here because class name matches filename
return Files::class;