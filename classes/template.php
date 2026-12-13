<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

use function Eleanor\{BugFileLine, AwareInclude};

/** Template loader */
enum Template_Type
{
	case dir;
	case array;
	case object;

	/** Get a type-specific template
	 * @param mixed ...$a See description in methods below
	 * @return ?string */
	function Get(...$a):?string
	{
		return match($this){
			self::dir => $this->Dir(...$a),
			self::array => $this->Array(...$a),
			self::object => $this->Object(...$a),
		};
	}

	/** Templates based on a directory with files
	 * @param string $n Template name
	 * @param array $p List of variables
	 * @param string $ext Extension of file
	 * @param string $path Path to files
	 * @param array $files List of files
	 * @return ?string */
	private function Dir(string$n,array$p,string$ext,string$path,array$files):?string
	{
		if(!\in_array($n,$files,true))
			return null;

		try
		{
			\ob_start();

			$content=AwareInclude($path.\DIRECTORY_SEPARATOR.$n.$ext,$p);

			if($content===null)
				return null;

			if($content===1)
				$content='';

			return \ob_get_contents().$content;
		}
		finally
		{
			\ob_end_clean();
		}
	}

	/** Templates based on arrays. Variables are supported only for \Closure-s. The requirements for \Closure are equal
	 * to those for object methods - see below.
	 * @param string $n Template name
	 * @param array $p List of variables
	 * @param array $a Array with string or \Closure templates
	 * @return ?string */
	private function Array(string$n,array$p,array$a):?string
	{
		if(isset($a[$n]))
			return($a[$n] instanceof \Closure ? $a[$n](...$p) : $a[$n]);

		return null;
	}

	/** Templates based on object. Variables are passed to methods as named arguments, default values are recommended
	 * to be obtained via spread-operator ..., each method should return ?string.
	 * @param string $n Template name
	 * @param array $p List of variables
	 * @param object $O Object with methods
	 * @return ?string */
	private function Object(string$n,array$p,object$O):?string
	{
		# Support only for explicit methods
		return \method_exists($O,$n) ? $O->$n(...$p) : null;
	}
}

/** Template loader and renderer */
class Template extends \Eleanor\Abstracts\Append implements \ArrayAccess
{
	/** Extension of processed files, must start with . */
	const string EXT='.php';

	/** @var array $queue Template sources to load. Values appended via $T[]. Accepted values are:
	 * string as paths to folder with files;
	 * string as paths to file returning array or object;
	 * object;
	 * array;
	 * Sources are checked in reverse appending order: the last added source has the highest priority. */
	protected(set) array $queue=[];

	/** @var bool Flag allowing appending results to storage property */
	private bool $append=true;

	/** @var Template $content Accessing object through content property disables appending and passes content of storage as 'content' variable to the next template. Intended usage:
	 * $T->Header(...)->content->Page(...) */
	public self $content {
		get{
			$this->append=false;
			return $this;
		}
	}

	/** @var Template Provide clone of this object for secondary instances */
	protected self $clone {
		get{
			$clone=clone$this;

			$clone->queue=&$this->queue;
			$clone->loaded=&$this->loaded;
			$clone->default=&$this->default;
			$clone->computed=&$this->computed;

			return $clone;
		}
	}

	/** @var array $loaded Loaded templates [type, contents] */
	private array $loaded=[];

	/** @param array|string $queue See description above
	 * @var array $default Default variables being passed to all templates. Can be accessed via ArrayAccess
	 * @var array $computed Array of closures: computed variables being passed to all templates. */
	function __construct(array|string$queue=[],private array$default=[],private array$computed=[])
	{
		$this->queue=(array)$queue;
	}

	/** Template source
	 * @param string $n Template name
	 * @param array $a Arguments
	 * @return string|self
	 * @throws E */
	function __invoke(string$n,...$a):string|self
	{
		$fresh=[];

		try
		{
			while($this->queue)
			{
				$item=\array_pop($this->queue);

				# Templates based on array
				if(\is_array($item))
					$fresh[]=[Template_Type::array,$item];

				# Templates based on object
				elseif(\is_object($item))
					$fresh[]=[Template_Type::object,$item];

				# Templates based on directory: there are files inside it
				elseif(\is_dir($item))
				{
					$files=[];

					foreach(\scandir($item) ?: [] as $f)
						if(\str_ends_with($f,static::EXT))
							$files[]=\strrchr($f,'.',true);

					if($files)
						$fresh[]=[Template_Type::dir,[\rtrim($item,\DIRECTORY_SEPARATOR),$files]];
				}

				# Templates based on file: either object or array
				elseif(\is_file($item))
				{
					\ob_start();

					try{
						$content=AwareInclude($item);
					}finally{
						\ob_end_clean();
					}

					if(\is_array($content))
						$fresh[]=[Template_Type::array,$content];
					elseif(\is_object($content))
						$fresh[]=[Template_Type::object,$content];
				}
			}
		}
		finally
		{
			if($fresh)
				\array_unshift($this->loaded,...$fresh);
		}

		$vars=$this->default;

		# Computed variables
		foreach($this->computed as $k=>$v)
			$vars[$k]=$v();

		# Flushing storage as content variable
		if(!$this->append)
		{
			$vars['content']=$this->storage;

			$this->storage='';
			$this->append=true;
		}

		# Searching for the template
		foreach($this->loaded as [$Type,$item])
		{
			if($Type===Template_Type::dir)
			{
				# The only parameter passed as an array to the directory template is extracted as variables. This allows passing &links.
				$extract??=isset($a[0]) && \count($a)==1 && \is_array($a[0]);

				$result=$Type->Get($n,($extract ? $a[0] : $a)+$vars,static::EXT,...$item);
			}
			else
				$result=$Type->Get($n,$a+$vars,$item);

			if(null!==$result)
				return parent::__invoke($result);
		}

		throw new E("Template '$n' not found",E::PHP,...BugFileLine($this));
	}

	/** Set a default variable or append the template source to the queue
	 * @param ?string $offset Key
	 * @param mixed $value Value. If value is a static \Closure, it is assumed to be a computed variable. */
	function offsetSet(mixed$offset,mixed$value):void
	{
		if($offset===null)
			$this->queue[]=$value;
		elseif(($value instanceof \Closure) && new \ReflectionFunction($value)->isStatic())
		{
			$this->computed[$offset]=$value;
			unset($this->default[$offset]);
		}
		else
		{
			$this->default[$offset]=$value;
			unset($this->computed[$offset]);
		}
	}

	/** Check default variable availability
	 * @param string $offset Key
	 * @return bool */
	function offsetExists(mixed$offset):bool
	{
		return \array_key_exists($offset,$this->default) || \array_key_exists($offset,$this->computed);
	}

	/** Unset default variable
	 * @param string $offset Key */
	function offsetUnset(mixed$offset):void
	{
		unset($this->default[$offset],$this->computed[$offset]);
	}

	/** Get default variable value. Undefined variables will return null, allowing you to create multidimensional arrays in a single line.
	 * @param string $offset Key
	 * @return mixed */
	function &offsetGet(mixed$offset):mixed
	{
		if(isset($this->computed[$offset]))
		{
			# Only variable references should be returned by reference
			$ref=$this->computed[$offset]();
			return $ref;
		}

		if(!isset($this->default[$offset]))
			$this->default[$offset]=null;

		return $this->default[$offset];
	}
}

# Not required here because class name matches filename
return Template::class;