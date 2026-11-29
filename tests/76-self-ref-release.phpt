--TEST--
Check that objects referring to themselves are released correctly
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventHttpRequest')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
$baseClass     = EVENT_NS . '\\EventBase';
$bevClass      = EVENT_NS . '\\EventBufferEvent';
$listenerClass = EVENT_NS . '\\EventListener';
$httpClass     = EVENT_NS . '\\EventHttp';
$connClass     = EVENT_NS . '\\EventHttpConnection';
$reqClass      = EVENT_NS . '\\EventHttpRequest';

$host = '127.0.0.1';
$port = 20000 + ((getmypid() + 7) % 20000);

$base = new $baseClass();

// Objects in an array live until shutdown destructors
$keep = [];

// Freed mid-script
for ($i = 0; $i < 3; $i++) {
	$pair = $bevClass::createPair($base);
	unset($pair);
}

$keep[] = $bevClass::createPair($base);
$keep[] = new $listenerClass($base, function () {}, null,
	$listenerClass::OPT_CLOSE_ON_FREE | $listenerClass::OPT_REUSEABLE, -1, "$host:0");

$http = new $httpClass($base);
$http->setDefaultCallback(function ($req) use (&$keep) {
	// Internal objects owning a reference to themselves
	$keep[] = $req->getConnection();
	$keep[] = $req->getBufferEvent();
	$req->sendReply(200, 'OK');
});
$http->bind($host, $port);

$conn = new $connClass($base, null, $host, $port);
$keep[] = $conn;

$req = new $reqClass(function ($req) use ($base) {
	echo "reply: ", $req ? $req->getResponseCode() : 'none', "\n";
	$base->exit();
});
$conn->makeRequest($req, $reqClass::CMD_GET, '/');

$base->loop();
echo "kept: ", count($keep), "\n";
?>
--EXPECT--
reply: 200
kept: 5
