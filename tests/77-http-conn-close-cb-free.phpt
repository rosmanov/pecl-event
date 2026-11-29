--TEST--
Check that freeing EventHttpConnection with a close callback doesn't use the freed callback
--SKIPIF--
<?php
if (!class_exists(EVENT_NS . '\\EventHttpRequest')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
(function () {
	$baseClass = EVENT_NS . '\\EventBase';
	$httpClass = EVENT_NS . '\\EventHttp';
	$connClass = EVENT_NS . '\\EventHttpConnection';
	$reqClass  = EVENT_NS . '\\EventHttpRequest';

	$host = '127.0.0.1';
	$port = 20000 + ((getmypid() + 8) % 20000);

	$base = new $baseClass();
	$http = new $httpClass($base);
	$http->setDefaultCallback(function ($req) {
		$req->sendReply(200, 'OK');
	});
	$http->bind($host, $port);

	$state = ['replies' => 0, 'closed' => 0];

	$request = function (bool $close) use ($base, $connClass, $reqClass, $host, $port, &$state) {
		$conn = new $connClass($base, null, $host, $port);
		$conn->setCloseCallback(function () use (&$state) {
			$state['closed']++;
		});
		$req = new $reqClass(function ($req) use ($base, &$state) {
			if ($req && $req->getResponseCode() === 200) {
				$state['replies']++;
			}
			$base->exit();
		});
		if ($close) {
			$req->addHeader('Connection', 'close', $reqClass::OUTPUT_HEADER);
		}
		$conn->makeRequest($req, $reqClass::CMD_GET, '/');
		return $conn;
	};

	// Freed while the keep-alive connection is open: the close callback must not run.
	// Many iterations: a single use-after-free doesn't always crash
	for ($i = 0; $i < 1000; $i++) {
		$conn = $request(false);
		$base->loop();
		$conn = null;
	}
	echo "replies: {$state['replies']}, closed after free: {$state['closed']}\n";

	// Closed by the peer while alive: the close callback runs
	$conn = $request(true);
	$base->loop();
	$base->exit(0.2);
	$base->loop();
	echo "closed by peer: {$state['closed']}\n";
	$conn = null;
})();
?>
--EXPECT--
replies: 1000, closed after free: 0
closed by peer: 1
