<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

use function Eleanor\AwareInclude;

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
		# Match public methods case-sensitively, consistent with other template sources.
		return \in_array($n,\get_class_methods($O),true) ? $O->$n(...$p) : null;
	}
}

/** Template loader and renderer */
class Template extends \Eleanor\Abstracts\Append implements \ArrayAccess
{
	/** Extension of processed files, must start with . */
	const string EXT='.php';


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

			$clone->loaded=&$this->loaded;
			$clone->default=&$this->default;
			$clone->computed=&$this->computed;

			return $clone;
		}
	}

	/** @var array $loaded Loaded templates [type, contents] */
	private array $loaded=[];

	/** Register template sources. The last added source has the highest priority.
	 * @param array|string $sources A single path or a list of sources. Each source can be
	 *  - a path to a directory containing template files
	 *  - a path to a PHP file returning an array or object
	 *  - an array of strings or \Closure instances keyed by template name
	 *  - an object whose public methods serve as templates
	 *  To register a single template collection (array or object), use new Template([$templates]).
	 *  Additional sources can be registered via $T[]=$source.
	 * @param array $default Default variables for all templates, accessible via ArrayAccess (e.g. $T['title'])
	 * @param array $computed Callbacks keyed by variable name, evaluated on every render, even when the caller overrides their values.
	 * @throws E If a source path points to neither a file nor a directory
	 * @throws \Throwable If a PHP source file throws during registration */
	function __construct(array|string$sources=[],private array$default=[],private array$computed=[])
	{
		foreach((array)$sources as $src)
			$this[]=$src;
	}

	/** Render a template.
	 * 𝕋 (U+1D54B, Mathematical Double-Struck Capital T) stands for Template and helps avoid conflicts with named template arguments.
	 * @param string $𝕋 Template name
	 * @param mixed ...$a Positional and named template arguments
	 * @return string|self Rendered output on the primary instance, or $this when chaining calls
	 * @throws E If the template is not found */
	function __invoke(string$𝕋,...$a):string|self
	{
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

		# Search templates in the reverse registration order
		$k=\count($this->loaded);

		while($k-->0)
		{
			[$Type,$item]=$this->loaded[$k];

			if($Type===Template_Type::dir)
			{
				# The only parameter passed as an array to the directory template is extracted as variables. This allows passing &links.
				$extract??=isset($a[0]) && \count($a)==1 && \is_array($a[0]);

				$result=$Type->Get($𝕋,($extract ? $a[0] : $a)+$vars,static::EXT,...$item);
			}
			else
				$result=$Type->Get($𝕋,$a+$vars,$item);

			if(null!==$result)
				return parent::__invoke($result);
		}

		throw new E("Template '$𝕋' not found",E::PHP,...\Eleanor\CallSite::Locate());
	}

	/** Set a default variable or register a template source.
	 * @param ?string $offset Key
	 * @param mixed $value Value. If value is a static \Closure, it is assumed to be a computed variable.
	 * @throws \Throwable */
	function offsetSet(mixed$offset,mixed$value):void
	{
		if($offset!==null)
		{
			if(($value instanceof \Closure) && new \ReflectionFunction($value)->isStatic())
			{
				$this->computed[$offset]=$value;
				unset($this->default[$offset]);
			}
			else
			{
				$this->default[$offset]=$value;
				unset($this->computed[$offset]);
			}

			return;
		}

		if(\is_string($value))
		{
			if(\is_dir($value))
			{
				$files=[];

				foreach(\scandir($value) ?: [] as $f)
					if(\str_ends_with($f,static::EXT))
						$files[]=\strrchr($f,'.',true);

				if($files)
					$this->loaded[]=[Template_Type::dir,[\rtrim($value,\DIRECTORY_SEPARATOR),$files]];

				return;
			}

			\ob_start();

			try{
				$value=AwareInclude($value);
			}finally{
				\ob_end_clean();
			}
		}

		if(\is_array($value))
			$this->loaded[]=[Template_Type::array,$value];
		elseif(\is_object($value))
			$this->loaded[]=[Template_Type::object,$value];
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

# Not required here because the symbol name matches the filename and no alias is needed.
return Template::class;