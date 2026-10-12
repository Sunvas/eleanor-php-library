<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Abstracts;

/** Fluent string builder based on sequential method calls.
 * Each dynamic method call appends its generated string to an internal accumulator. Casting the object to string
 * returns the accumulated result and clears it. */
abstract class Append extends \Eleanor\Basic implements \Stringable
{
	/** @var bool Whether this object is the primary builder instance. Each fluent chain operates on a cloned secondary instance. */
	readonly bool $primary;

	/** @var string Accumulator for generated method results */
	protected string $storage='';

	/** @var Append Provide clone of this object for secondary instances */
	protected self $clone {
		get=>clone$this;
	}

	/** Initialize the primary builder instance */
	function __construct()
	{
		$this->primary=true;
	}

	function __clone()
	{
		$this->primary=false;
	}

	/** Return accumulated string and clear accumulator.
	 * @return string */
	function __toString():string
	{
		$s=$this->storage;
		$this->storage='';
		return $s;
	}

	/** Append a fragment to secondary instances or return it for primary instances.
	 * @param string $n Fragment
	 * @param mixed ...$a Additional arguments
	 * @return string|self String for primary instances, self for secondary instances */
	function __invoke(string$n,...$a):string|self
	{
		if($this->primary)
			return $n;

		$this->storage.=$n;

		return $this;
	}

	/** Fluent interface implementation: generates a fragment and appends it to the accumulator.
	 * @param string $n Fragment name
	 * @param array $a Fragment arguments
	 * @return static */
	function __call(string$n,array$a):static
	{
		if($this->primary)
		{
			$O=$this->clone;
			return $O($n,...$a);
		}

		return $this($n,...$a);
	}
}

# Not required here because class name matches filename
return Append::class;