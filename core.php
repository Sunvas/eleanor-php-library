<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor;

use Eleanor\Classes\{E, Output};
use Eleanor\Traits\FL4E;

/** @var string Encoding of Eleanor's files and internal string operations */
const CHARSET = 'UTF-8';

/** @var string Base domain name */
\defined('Eleanor\DOMAIN')||\define('Eleanor\DOMAIN',\filter_var($_SERVER['HTTP_HOST'] ?? '',\FILTER_VALIDATE_DOMAIN,\FILTER_FLAG_HOSTNAME) ? $_SERVER['HTTP_HOST'] : '');

/** @var string Base site path relative to the domain root with trailing slash */
\defined('Eleanor\SITEDIR')||\define('Eleanor\SITEDIR',\strrchr($_SERVER['SCRIPT_NAME'] ?? '','/',true).'/');

/** @var string Current request protocol prefix (http:// or https://) */
\defined('Eleanor\PROTOCOL')||\define('Eleanor\PROTOCOL',($_SERVER['HTTPS'] ?? '')=='on' ? 'https://' : 'http://');

/** @var int Internal base timestamp used for compact relative time storage */
\defined('Eleanor\BASE_TIME')||\define('Eleanor\BASE_TIME',\gmmktime(0,0,0,1,1,2025));

/** Safely include the PHP file with custom scope variables.
 * Output buffering is automatically handled and exceptions are rethrown after cleanup.
 * @param string $file Absolute file path
 * @param array $vars Variables extracted into file scope. Invalid variable names are prefixed with "var".
 * @return mixed
 * @throws E */
function AwareInclude(string$file,array$vars=[]):mixed
{
	if(!\is_file($file))
		throw new E('Missing file '.(\str_starts_with($file,SITEDIR) ? \substr($file,\strlen(SITEDIR)) : $file),E::SYSTEM);

	$level=\ob_get_level();
	\ob_start();

	try
	{
		$r=(function()use($file,$vars){
			# Storing include path in the unnamed variable so extract(EXTR_OVERWRITE) cannot replace it with a user-supplied variable.
			${''}=$file;

			if($vars)
				\extract($vars,EXTR_PREFIX_INVALID|EXTR_OVERWRITE|EXTR_REFS,'var');

			return include ${''};
		})();

		while(\ob_get_level()>$level)
			if(!\ob_end_flush())
				break;
	}
	catch(\Throwable$E)
	{
		while(\ob_get_level()>$level)
			if(!\ob_end_clean())
				break;

		throw$E;
	}

	return $r;
}

/** Eleanor's Blue Screen of Death.
 * Displays fatal error information and terminates script execution with exit code 1.
 * In CLI mode, the report is written to STDERR. For HTTP requests, the status is set to 503 unless headers have already been sent.
 * @param string $error Error message
 * @param int|string $code Error code
 * @param ?string $file Source file path
 * @param ?int $line Source line number
 * @param ?string $hint Suggested fix or additional diagnostic hint
 * @param mixed $input Data associated with the crash
 * @return never */
function BSOD(string$error,int|string$code,?string$file,?int$line,?string$hint=null,mixed$input=null):never
{
	try{
		$Tpl=new Classes\Template(Library::$bsod);
		$type=Library::$cli ? 'cli' : match(Library::$bsodtype){
			Output::HTML=>'html',
			Output::JSON=>'json',
			default=>'text'
		};

		$out=$Tpl($type,$error,$code,$file,$line,$hint,$input);
	}catch(\Throwable$E){
		$out=$E->getMessage();
		Library::$bsodtype='text/plain';
	}

	while(\ob_get_level())
		if(!\ob_end_clean())
			break;

	if(Library::$cli)
		\fwrite(\STDERR, $out);
	else
	{
		Output::SendHeaders(Library::$bsodtype,503,0);
		echo$out;
	}

	exit(1);
}

/** Namespace-aware class autoloader with support for class aliases, lowercase filenames, and kebab-case filenames.
 * @param string $c Fully qualified class name
 * @param string $dir Base directory for class lookup
 * @param string $ns Namespace filter
 * @throws E */
function Autoloader(string$c,string$dir=__DIR__,string$ns=__NAMESPACE__):void
{
	if(!\str_starts_with($c,$ns.'\\'))
		return;

	$dest=\substr($c,\strlen($ns));
	$dest=\strtr($dest,'\\','/').'.php';

	$lc=\strtolower($dest);
	$path=$dir.$lc;
	$exists=\is_file($path);

	# Support of kebab-case filenames
	if(!$exists)
	{
		$count=0;
		$kebab=\preg_replace('#([a-z])([A-Z])#','\\1-\\2',$dest,count:$count);

		if($count>0)
		{
			$path=$dir.\strtolower($kebab);
			$exists=\is_file($path);
		}
	}

	if($exists)
	{
		$r=(fn()=>require$path)();

		# enum_exists() is intentionally omitted because class_exists() also recognizes enums.
		if(\class_exists($c,false) or \interface_exists($c,false) or \trait_exists($c,false))
			return;

		# Trying to make the symbol available from namespace
		if(\is_string($r) and \class_alias($r,$c,false))
			return;
	}

	$what=match(\strstr(\ltrim($lc,'/'), '/', true)){
		'enums'=>'Enum',
		'traits'=>'Trait',
		'interfaces'=>'Interface',
		'abstracts'=>'Abstract class',
		default=>'Class'
	};

	if(\class_exists('\Eleanor\Classes\E',false) or include(__DIR__.'/classes/e.php'))
		throw new E($what.' not found: '.$c,E::PHP,...CallSite::Locate());
}

# Autoloader loads only files from Eleanor PHP Library
\spl_autoload_register(Autoloader(...));

/** Define diagnostic call boundaries. */
#[\Attribute(\Attribute::TARGET_CLASS|\Attribute::TARGET_METHOD|\Attribute::TARGET_FUNCTION)]
final readonly class CallSite
{
	function __construct(public bool $skip=true){}

	/** Locate the call site, respecting diagnostic boundaries.
	 * @param bool $skip Whether to skip components marked with this attribute
	 * @return array File and line, or an empty array if unavailable */
	static function Locate(bool$skip=true):array
	{
		$db=\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT|\DEBUG_BACKTRACE_IGNORE_ARGS);

		for($i=1;isset($db[$i]);$i++)
		{
			$v=$db[$i];

			if(!isset($v['file'],$v['line']))
				continue;

			# Each frame stores the call site's coordinates, while the caller's identity is in the next frame.
			if($skip && self::IsSkipped($db[$i+1] ?? []))
				continue;

			return ['file'=>$v['file'],'line'=>$v['line']];
		}

		return [];
	}

	/** Determine whether a stack frame is transparent to call site lookup. */
	private static function IsSkipped(array$v):bool
	{
		if(isset($v['class']))
		{
			if(\method_exists($v['class'],$v['function'])
				&& $a=new \ReflectionMethod($v['class'],$v['function'])->getAttributes(self::class))
				return $a[0]->newInstance()->skip;

			for($R=new \ReflectionClass($v['object'] ?? $v['class']);$R;$R=$R->getParentClass())
				if($a=$R->getAttributes(self::class))
					return $a[0]->newInstance()->skip;
		}
		elseif(isset($v['function']) && \function_exists($v['function'])
			&& $a=new \ReflectionFunction($v['function'])->getAttributes(self::class))
			return $a[0]->newInstance()->skip;

		return false;
	}
}

/** Base class recommended for inheritance by all framework classes.
 * Provides common debugging and error-handling hooks that simplify bug detection and diagnostics. */
abstract class Basic
{
	/** Handle calls to undefined or inaccessible static methods.
	 * Subclasses can delegate unsupported calls to parent::__callStatic($n,$a) to preserve detailed diagnostic information.
	 * @param string $n Requested method name
	 * @param array $a Method arguments
	 * @throws \BadMethodCallException */
	#[CallSite]
	static function __callStatic(string$n,array$a)
	{
		throw new class(
			'Called undefined method '.static::class.' :: '.$n,
			1,...CallSite::Locate()
		) extends \BadMethodCallException{ use FL4E; };
	}

	/** Handle calls to undefined or inaccessible methods.
	 * If a readable, non-private instance property of the same name contains an invokable object, the call is forwarded to it.
	 * Subclasses can delegate unsupported calls to parent::__call($n,$a).
	 * @param string $n Requested method name
	 * @param array $a Method arguments
	 * @return mixed Value returned by the invoked object
	 * @throws \BadMethodCallException If no invokable object is found
	 * @throws \Throwable If reading the property or invoking the object fails */
	#[CallSite]
	function __call(string$n,array$a):mixed
	{
		if(\property_exists($this,$n))
		{
			$RP=new \ReflectionProperty($this,$n);

			if(!$RP->isPrivate() and !$RP->isStatic() and $RP->isReadable(self::class,$this) and \is_object($O=$this->$n) and \is_callable($O))
				return $O(...$a);
		}

		throw new class(
			'Called undefined method '.$this::class.' -› '.$n,
			0,...CallSite::Locate()
		) extends \BadMethodCallException{ use FL4E; };
	}

	/** Handle read access to undefined or inaccessible properties.
	 * Subclasses can delegate unsupported property reads to parent::__get($n) to preserve detailed diagnostic information.
	 * @param string $n Requested property name
	 * @return mixed
	 * @throws E */
	#[CallSite]
	function __get(string$n):mixed
	{
		throw new E('Reading unknown property '.$this::class.' -› '.$n,E::PHP,...CallSite::Locate());
	}
}

/** Assign on demand: lazy object proxy with reference replacement.
 * Delays object creation until first usage. Once created, the proxy replaces itself in the original referenced variable
 * with the real object instance. Useful for expensive services that may not be needed during every request. */
#[CallSite]
class Assign extends Basic implements \ArrayAccess
{
	/** @var array|\Closure Arguments passed to the creator closure */
	public array|\Closure $args;

	/** @param ?object &$link Reference that will receive the created object
	 * @param \Closure $Creator Closure that creates and returns the target object
	 * @param mixed ...$args Arguments passed to the creator closure */
	function __construct(protected ?object&$link,protected \Closure$Creator,...$args)
	{
		$this->args=$args;
	}

	/** Create the target object and replace the proxy reference with it */
	function Create():void
	{
		if(!isset($this->Creator))
			return;

		$args=\is_array($this->args)
			? $this->args
			: (array)($this->args)();

		$this->link=($this->Creator)(...$args);
		unset($this->Creator);
	}

	/** Bind the variable to the lazy object creator */
	static function Bind(?object&$link,\Closure$Creator,...$args):void
	{
		$link=new static($link,$Creator,...$args);
	}

	/** Create the target object and read its property by reference.
	 * If the property cannot be returned by reference (readonly, no &__get), falls back to by-value access.
	 * @param string $n Property name
	 * @return mixed */
	function &__get(string$n):mixed
	{
		$this->Create();

		# Taking a reference to the result of a by-value __get() can trigger E_NOTICE even on a simple read.
		if(\method_exists($this->link,__FUNCTION__) and !new \ReflectionMethod($this->link,__FUNCTION__)->returnsReference())
		{
			$RP=\property_exists($this->link,$n) ? new \ReflectionProperty($this->link,$n) : null;

			if(!$RP?->isPublic() or !$RP->isInitialized($this->link))
			{
				$link=$this->link->$n;
				return $link;
			}
		}

		# Prefer reference access for transparent proxying. Fall back to value access when reference acquisition fails.
		# This may cause a failing getter to be evaluated twice.
		try{
			$link=&$this->link->$n;
		}catch(\Error){
			$link=$this->link->$n;
		}

		return $link;
	}

	function __set(string$n,mixed$v):void
	{
		$this->Create();
		$this->link->$n=$v;
	}

	function __isset(string$n):bool
	{
		$this->Create();
		return isset($this->link->$n);
	}

	function __unset(string$n):void
	{
		$this->Create();
		unset($this->link->$n);
	}

	/** Create the target object and call its method.
	 * @param string $n Method name
	 * @param array $a Method arguments
	 * @return mixed */
	function __call(string$n,array$a):mixed
	{
		$this->Create();
		return $this->link->$n(...$a);
	}

	/** Create the target object and invoke it
	 * @return mixed */
	function __invoke(...$a):mixed
	{
		$this->Create();
		return ($this->link)(...$a);
	}

	function offsetSet(...$a):void
	{
		$this->__call(__FUNCTION__,$a);
	}

	function offsetExists(...$a):bool
	{
		return $this->__call(__FUNCTION__,$a);
	}

	function offsetUnset(...$a):void
	{
		$this->__call(__FUNCTION__,$a);
	}

	function &offsetGet(mixed$offset):mixed
	{
		$this->Create();

		# Taking a reference to the result of a user-defined by-value offsetGet() can trigger E_NOTICE even on a simple read.
		if($this->link instanceof \ArrayAccess)
		{
			$RM=new \ReflectionMethod($this->link,__FUNCTION__);

			if($RM->isUserDefined() and !$RM->returnsReference())
			{
				$v=$this->link[$offset];
				return $v;
			}
		}

		return $this->link[$offset];
	}
}

/** Shared runtime settings and error handling configuration of Eleanor PHP Library. */
abstract class Library extends Basic
{
	static
		/** @var ?callable Previous error handler */
		$old_error_handler,

		/** @var ?callable Previous exception handler */
		$old_exception_handler,

		/** @var callable Selective handler for errors (file): should return true if the error should be handled for the passed file */
		$handle_errors,

		/** @var callable Selective handler for exceptions (Throwable): should return true if the exception should be handled */
		$handle_exceptions;

	/** @var bool Whether the script is running in CLI mode */
	static bool $cli=false;

	static string
		/** @var string Directory path where log files are stored */
		$logs,

		/** @var string Path to the Blue Screen of Death template */
		$bsod=__DIR__.'/bsod.php',

		/** @var string MIME type of the Blue Screen of Death response */
		$bsodtype='text/html';
}

if(\PHP_SAPI==='cli')
{
	Library::$cli=true;
	Library::$bsodtype='cli';
}

# By default, logs are stored in the site's ./logs directory. Web access to this directory should be restricted.
Library::$logs=\rtrim(\getenv('DOCUMENT_ROOT') ?: \getcwd(),\DIRECTORY_SEPARATOR).'/logs/';

# The filter receives the source file path and decides whether the error/exception should be logged.
Library::$handle_errors=fn($f)=>\str_starts_with($f,__DIR__) || \str_starts_with($f,\getenv('DOCUMENT_ROOT') ?: \getcwd());
Library::$handle_exceptions=fn(\Throwable$E)=>\call_user_func(Library::$handle_errors,$E->getFile());

Library::$old_error_handler=\set_error_handler(function($c,$error,$f,$l):bool{
	# Skip @ suppressed errors
	if(!(\error_reporting() & $c))
		return true;

	if(!\call_user_func(Library::$handle_errors,$f,$c))
		return Library::$old_error_handler && \call_user_func(Library::$old_error_handler,$c,$error,$f,$l)!==false;

	if($c & (\E_USER_ERROR | \E_RECOVERABLE_ERROR))
		$type='Error ';
	elseif($c & (\E_WARNING | \E_USER_WARNING))
		$type='Warning ';
	elseif($c & (\E_NOTICE | \E_USER_NOTICE))
		$type='Notice ';
	elseif($c & (\E_DEPRECATED | \E_USER_DEPRECATED))
		$type='Deprecated ';
	else
		$type='';

	new E($type.$error,E::PHP,file:$f,line:$l)->Log();

	return true;
});

Library::$old_exception_handler=\set_exception_handler(function(\Throwable$E):void{
	if(!\call_user_func(Library::$handle_exceptions,$E))
	{
		if(Library::$old_exception_handler)
		{
			\call_user_func(Library::$old_exception_handler,$E);
			return;
		}

		throw $E;
	}

	$f=$E->getFile();
	$l=$E->getLine();
	$c=$E->getCode();
	$m=$E->getMessage();

	if($E instanceof Interfaces\Loggable)
		$E->Log();

	# Patch for the case when autoloader is off
	elseif(\class_exists('\Eleanor\Classes\E',false) or include(__DIR__.'/classes/e.php'))
	{
		$t=match(true){
			$E instanceof \ValueError=>E::DATA,
			$E instanceof \LogicException || $E instanceof \Error=>E::PHP,
			$E instanceof \RuntimeException=>E::SYSTEM,
			default=>E::USER
		};

		E::FromThrowable($E,$t)->Log();
	}

	BSOD($m,$c,$f,$l,$E->hint ?? '',$E->input ?? null);
});