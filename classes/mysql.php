<?php # Eleanor PHP Library © 2025 · https://eleanor-cms.com/library
namespace Eleanor\Classes;

use Eleanor\CallSite;

/** Database helper based on MySQLi driver */
#[CallSite]
class MySQL extends \Eleanor\Basic
{
	/** @var \MySQLi MySQLi driver instance */
	readonly \MySQLi $M;

	/** Connect to MySQL server
	 * @see https://www.php.net/manual/en/mysqli.construct.php
	 * @param null|string|\MySQLi $host MySQLi object, IP address, or hostname. Prepending host by p: opens a persistent connection.
	 * @param ?string $user Username
	 * @param ?string $pass Password
	 * @param ?string $db Default database name
	 * @param string $charset Character set
	 * @param bool $sync Whether to synchronize MySQL session time zone with PHP time zone
	 * @param ?int $port Port number
	 * @param ?string $socket Socket path
	 * @throws EM */
	function __construct(null|string|\MySQLi$host=null,?string$user=null,#[\SensitiveParameter]?string$pass=null,?string$db=null,string$charset='utf8mb4',bool$sync=true,?int$port=null,?string$socket=null)
	{
		if($host instanceof \MySQLi)
		{
			$this->M=$host;
			return;
		}

		$M=new \MySQLi;
		$M->options(\MYSQLI_OPT_INT_AND_FLOAT_NATIVE,1);

		try{
			if(!$M->real_connect($host,$user,$pass,$db,$port,$socket))
				throw new EM($M->connect_error,EM::CONNECT,...CallSite::Locate(),errno:$M->connect_errno,params:\compact('host','user','db','port','socket'));
		}catch(\mysqli_sql_exception$E){
			throw new EM($E->getMessage(),EM::CONNECT,$E,...CallSite::Locate(),errno:$E->getCode(),params:\compact('host','user','db','port','socket'));
		}

		try{
			if(!$M->set_charset($charset))
				throw new EM($M->error,EM::OTHER,...CallSite::Locate(),errno:$M->errno,query:$charset);
		}catch(\mysqli_sql_exception$E){
			throw new EM($E->getMessage(),EM::OTHER,$E,...CallSite::Locate(),errno:$E->getCode(),query:$charset);
		}

		$this->M=$M;

		if($sync)
			$this->SyncTimeZone();
	}

	/** Proxy for accessing MySQLi driver properties
	 * @param string $n Property name
	 * @throws E
	 * @return mixed */
	function __get(string$n):mixed
	{
		if(\property_exists($this->M,$n))
			return $this->M->$n;

		return parent::__get($n);
	}

	/** Proxy for calling MySQLi driver methods
	 * @param string $n Method name
	 * @param array $a Arguments
	 * @throws \BadMethodCallException
	 * @return mixed */
	function __call(string$n,array$a):mixed
	{
		if(\method_exists($this->M,$n))
			return $this->M->$n(...$a);

		return parent::__call($n,$a);
	}

	/** Synchronize MySQL session time zone with PHP time zone.
	 * @throws EM */
	function SyncTimeZone():void
	{
		$o=\date_offset_get(\date_create());
		$s=$o<0 ? '-' : '+';
		$o=\abs($o);
		$s.=\sprintf('%02d:%02d',\intdiv($o,3600),($o % 3600) / 60);

		$this->Query("SET TIME_ZONE='$s'",null);
	}

	/** Execute an SQL query.
	 * @param string $q SQL query
	 * @param ?int $mode Result mode for mysqli::query(). Pass null to use mysqli::real_query(). In this case, retrieve any result set separately using store_result() or use_result().
	 * @return true|\mysqli_result True if $mode is null, MYSQLI_ASYNC is set or the query produces no result set. Otherwise, the result set.
	 * @throws EM If MySQLi reports a query error
	 * @throws \ValueError If mysqli::query() receives an empty query or an invalid result mode */
	function Query(string$q,?int$mode=\MYSQLI_STORE_RESULT):true|\mysqli_result
	{
		try{
			$R=$mode===null ? $this->M->real_query($q) : $this->M->query($q,$mode);
		}catch(\mysqli_sql_exception$E){
			throw new EM($E->getMessage(),EM::QUERY,$E,...CallSite::Locate(),errno:$E->getCode(),query:$q);
		}

		if($R===false)
			throw new EM($q ? $this->M->error : 'Empty query',EM::QUERY,...CallSite::Locate(),errno:$this->M->errno,query:$q);

		return $R;
	}

	/** Execute INSERT query
	 * @param string $t Table name
	 * @param array $d Data. Formats are described in Insert4 method
	 * @param bool|string|array $ignore_odku IGNORE flag or contents for ON DUPLICATE KEY UPDATE structure
	 * @param list<?scalar> $params Values for positional placeholders, in order (for ODKU).
	 * @return int|string Insert ID
	 * @throws EM */
	function Insert(string$t,array$d,bool|string|array$ignore_odku=true,array$params=[]):int|string
	{
		if(\is_bool($ignore_odku))
		{
			$ext=$ignore_odku ? ' IGNORE' : '';
			$odku='';
		}
		else
		{
			$ext='';
			$odku=' ON DUPLICATE KEY UPDATE ';

			if(\is_string($ignore_odku))
				$odku.=$ignore_odku;
			else
			{
				foreach($ignore_odku as $k=>&$v)
					$v="`$k`=".$this->Escape($v);

				$odku.=\join(',',$ignore_odku);
			}
		}

		[$insert,$params2]=$this::Insert4($d);

		if(\array_unshift($params,...$params2)>0)
		{
			$stmt=$this->Execute("INSERT$ext INTO `$t`".$insert.$odku,$params,false);
			return [$stmt->insert_id,$stmt->close()][0];
		}

		$this->Query("INSERT$ext INTO `$t`".$insert.$odku,null);
		return $this->M->insert_id;
	}

	/** Execute REPLACE query
	 * @param string $t Table name
	 * @param array $d Data. Formats are described in Insert4 method
	 * @return int Affected rows
	 * @throws EM */
	function Replace(string$t,array$d):int
	{
		[$insert,$params]=$this::Insert4($d);

		if(!$params)
		{
			$this->Query("REPLACE INTO `$t` ".$insert,null);

			return $this->M->affected_rows;
		}

		$stmt=$this->Execute("REPLACE INTO `$t` ".$insert,$params,false);
		return [$stmt->affected_rows,$stmt->close()][0];
	}

	/** Generate the field list and VALUES clause for INSERT and REPLACE queries.
	 * @param non-empty-array $d Data representing at least one row:
	 *  ['name'=>'Alex','age'=>25] or
	 *  ['name'=>['Alex','Ivan'],'age'=>[25,43]] or
	 *  [['name'=>'Alex','age'=>25],['name'=>'Ivan','age'=>43]] or
	 *  [['name'=>'Alex','age'=>25],['Ivan',43]]
	 *
	 * For row-oriented data, the first row defines field names and their order. Subsequent rows may use field names or
	 * positional indexes. Named values take precedence even when explicitly set to null. Missing values and shorter
	 * columns are padded with NULL. Closures are treated as trusted raw SQL expressions.
	 * @return array{string, list<mixed>} SQL fragment and parameters in placeholder order */
	static function Insert4(array$d):array
	{
		$params=[];
		$map=self::PrepareValue(?,$params);

		if(\array_is_list($d))
		{
			$fields=\array_keys(\array_first($d));
			$rows=[];

			foreach($d as $input)
			{
				$group=[];

				foreach($fields as $index=>$field)
					$group[]=$map(\array_key_exists($field,$input) ? $input[$field] : ($input[$index] ?? null));

				$rows[]='('.\join(',',$group).')';
			}
		}
		else
		{
			$fields=\array_keys($d);

			$values=\array_values($d)
					|> \array_map(fn($v)=>\is_array($v) ? $v : [$v],?);

			$rows=\array_map(
				fn(...$row)=>'('.\join(',',\array_map($map,$row)).')',
				...$values
			);
		}

		return['(`'.\join('`,`',$fields).'`) VALUES '.\join(',',$rows),$params];
	}

	/** Execute UPDATE query
	 * @param string $t Table name
	 * @param array $d Data for update
	 * @param string|array $w Conditions (WHERE section without WHERE keyword).
	 * @param list<?scalar> $params Values for positional placeholders in $w (string only)
	 * @param bool $ignore IGNORE flag
	 * @return int Number of affected rows
	 * @throws EM */
	function Update(string$t,array$d,string|array$w,array$params=[],bool$ignore=true):int
	{
		if(!$d)
			return 0;

		$ext=$ignore ? ' IGNORE' : '';
		$q="UPDATE$ext `$t` SET ";
		$params2=[];

		foreach($d as $k=>$v)
			$q.="`$k`=".self::PrepareValue($v,$params2).',';

		$q=\rtrim($q,',').$this->Where($w);

		if(\array_unshift($params,...$params2)>0)
		{
			$stmt=$this->Execute($q,$params,false);
			return [$stmt->affected_rows,$stmt->close()][0];
		}

		$this->Query($q,null);
		return $this->M->affected_rows;
	}

	/** Execute DELETE or TRUNCATE query
	 * @param string $t Table name
	 * @param string|array $w Conditions without WHERE keyword. When empty, the table will be truncated.
	 * @param list<?scalar> $params Values for positional placeholders in $w (string only)
	 * @param bool $ignore IGNORE flag
	 * @return int Number of affected rows (0 for TRUNCATE)
	 * @throws EM */
	function Delete(string$t,string|array$w,array$params=[],bool$ignore=true):int
	{
		$w=$this->Where($w);

		# Truncating the table
		if($w==='')
		{
			if($params)
				throw new EM('Prepared parameters without WHERE clause',EM::OTHER,...CallSite::Locate());

			$this->Query("TRUNCATE TABLE `$t`",null);
			return 0;
		}

		$ext=$ignore ? ' IGNORE' : '';
		$q="DELETE$ext FROM `$t`".$w;

		if($params)
		{
			$stmt=$this->Execute($q,$params,false);
			return [$stmt->affected_rows,$stmt->close()][0];
		}

		$this->Query($q,null);
		return $this->M->affected_rows;
	}

	/** Generate SQL comparison for zero, one, or multiple values
	 * @param array $a Values to compare
	 * @param bool $not Whether to negate the comparison
	 * @return string SQL operator and escaped values
	 * @throws EM */
	function In(array$a,bool$not=false):string
	{
		if(\count($a)<2)
		{
			$v=\array_first($a);

			if($v===null)
				return $not ? ' IS NOT NULL' : ' IS NULL';

			return ($not ? '!=' : '=').$this->Escape($v);
		}

		$in=\array_map($this->Escape(?),$a)
			|> \join(',',?);

		return($not ? ' NOT' : '')." IN ($in)";
	}

	/** Generate WHERE clause
	 * @param string|array $w Conditions
	 * @return string
	 * @throws EM */
	protected function Where(string|array$w):string
	{
		if(\is_array($w))
		{
			foreach($w as $k=>&$v)
				$v="`$k`".($v===null ? ' IS NULL' : '='.$this->Escape($v));

			$w=\join(' AND ',$w);
		}

		return $w==='' ? '' : ' WHERE '.$w;
	}

	/** Return a raw SQL expression when possible. Otherwise, append the value
	 * to the prepared statement parameters and return its placeholder.
	 * @param mixed $v Value to prepare
	 * @param array $params Parameters in placeholder order */
	private static function PrepareValue(mixed$v,array&$params):mixed
	{
		$bypass=\is_string($v) ? null : static::Bypass($v);

		if($bypass!==null)
			return $bypass;

		$params[]=$v;
		return '?';
	}

	/** Bypass escaping for safe values
	 * @param mixed $p Value
	 * @return mixed Raw SQL value, or null when escaping is required */
	static function Bypass(mixed$p):mixed
	{
		if(\is_int($p) or \is_float($p))
			return $p;

		if(\is_bool($p))
			return+$p;

		if($p instanceof \Closure)
			return $p() ?? 'NULL';

		return $p===null ? 'NULL' : null;
	}

	/** Escape unsafe characters in SQL values.
	 * Closures are treated as trusted raw SQL expressions and are not escaped.
	 * @param null|int|float|string|bool|\Closure $p Value to escape
	 * @param bool $q Whether to wrap string result in quotes
	 * @param string $name Name used for debugging
	 * @return int|float|string
	 * @throws EM */
	function Escape(null|int|float|string|bool|\Closure$p,bool$q=true,string$name=''):int|float|string
	{
		if(!\is_string($p))
		{
			$bypass=$this::Bypass($p);

			if(\is_scalar($bypass))
				return $bypass;

			throw new EM(\is_object($p) ? 'Object of '.\get_class($p) : \gettype($p),EM::VALUE,query:$name);
		}

		return $q ? $this->M->quote_string($p) : $this->M->real_escape_string($p);
	}

	/** Prepared statements shortcut
	 * @param string $q Query
	 * @param list<?scalar> $params Values for positional placeholders, in order
	 * @param bool $result Whether to return MySQLi_result. When false, returns an open MySQLi_stmt that must be closed by caller.
	 * @throws EM
	 * @return \MySQLi_result | \MySQLi_stmt (depending on $result) */
	function Execute(string$q,array$params,bool$result=true):\MySQLi_result|\MySQLi_stmt
	{
		if(!$params)
			throw new EM('No data supplied for parameters of prepared statement',EM::PREPARED,...CallSite::Locate(),query:$q,params:$params);

		$stmt=null;
		$close=true;

		try{
			$stmt=$this->M->prepare($q);

			if($stmt and $this::BindParams($stmt,$params))
			{
				$close=$result;

				if(!$result)
					return $stmt;

				$R=$stmt->get_result();

				if($R===false)
					throw new EM($stmt->error ?: 'Statement did not return a result set',EM::PREPARED,...CallSite::Locate(),
						errno:$stmt->errno,
						query:$q,
						params:$params
					);

				return $R;
			}

			throw new EM($stmt ? $stmt->error : $this->M->error,EM::PREPARED,...CallSite::Locate(),
				errno:$stmt ? $stmt->errno : $this->M->errno,
				query:$q,
				params:$params
			);
		}catch(\mysqli_sql_exception$E){
			throw new EM($E->getMessage(),EM::PREPARED,$E,...CallSite::Locate(),errno:$E->getCode(),query:$q,params:$params);
		}finally{
			if($stmt and $close)
				$stmt->close();
		}
	}

	/** Bind parameters according to their types and execute the prepared statement.
	 * Since $stmt->execute($params) treats all values as strings, it is used directly only when all parameters are strings.
	 * Otherwise, parameters are explicitly bound using bind_param(). Booleans are converted to integers (0 or 1).
	 * @param \MySQLi_stmt $stmt Prepared statement
	 * @param list<?scalar> $params Values for positional placeholders, in order
	 * @return bool True on success, false on failure
	 * @throws EM If a parameter is neither scalar nor null
	 * @throws \mysqli_sql_exception If MySQLi reports a statement error in strict mode
	 * @throws \ValueError If execute() receives an invalid parameter list
	 * @throws \ArgumentCountError If the number of parameters passed to bind_param() differs from the number of placeholders */
	static function BindParams(\MySQLi_stmt$stmt,array$params):bool
	{
		$types='';

		foreach($params as $name=>&$p)
			if(\is_string($p))
				$types.='s';
			elseif(\is_int($p) || \is_null($p))
				$types.='i';
			elseif(\is_float($p))
				$types.='d';
			elseif(\is_bool($p))
			{
				$p=+$p;
				$types.='i';
			}
			else
				throw new EM(\is_object($p) ? 'Object of '.\get_class($p) : \gettype($p),EM::VALUE,...CallSite::Locate(),query:$name);

		# Skip explicit binding when all parameters are strings
		if(!\trim($types,'s'))
			return $stmt->execute($params);

		return $stmt->bind_param($types,...$params) && $stmt->execute();
	}
}

# Not required here because the symbol name matches the filename and no alias is needed.
return MySQL::class;