--TEST--
Check that getSocketName() assigns the address and port by reference
--FILE--
<?php
(function () {
	$baseClass     = EVENT_NS . '\\EventBase';
	$listenerClass = EVENT_NS . '\\EventListener';
	$utilClass     = EVENT_NS . '\\EventUtil';

	$base = new $baseClass();
	$l = new $listenerClass($base, function () {}, null,
		$listenerClass::OPT_CLOSE_ON_FREE | $listenerClass::OPT_REUSEABLE, -1, '127.0.0.1:0');

	// Previous values must be replaced
	$addr = 'old';
	$port = 'old';
	var_dump($l->getSocketName($addr, $port));
	var_dump($addr, is_int($port) && $port > 0);

	$srv = stream_socket_server('tcp://127.0.0.1:0');
	var_dump($utilClass::getSocketName($srv, $addr, $port));
	var_dump($addr, "$addr:$port" === stream_socket_get_name($srv, false));
})();
?>
--EXPECT--
bool(true)
string(9) "127.0.0.1"
bool(true)
bool(true)
string(9) "127.0.0.1"
bool(true)
