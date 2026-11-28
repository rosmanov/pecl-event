--TEST--
Check for EventListener error behaviour
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . "\\EventListener")) die("skip Event extra functions are disabled");
if (substr(PHP_OS, 0, 3) != "WIN") die('skip Run only on Windows');
if (version_compare(PHP_VERSION, '7.0.0') < 0) die('skip PHP 7+ only (exceptions)');
?>
--FILE--
<?php
$eventBaseClass = EVENT_NS . '\\EventBase';
$eventListenerClass = EVENT_NS . '\\EventListener';

$base = new $eventBaseClass();

$sock_paths = array (
	sys_get_temp_dir() . DIRECTORY_SEPARATOR . mt_rand() . ".sock" => FALSE,
	"127.0.0.1:0"                                                 => TRUE,
);

foreach ($sock_paths as $path => $expect) {
	$res = true;

	try {
		$listener = @new $eventListenerClass($base, function() {}, NULL, 0, -1, $path);
		$listener->free();
	} catch (Exception $e) {
		$res = false;
	}

	if (file_exists($path)) {
		unlink($path);
	}

	var_dump($expect == $res);
}
?>
--EXPECT--
bool(true)
bool(true)
