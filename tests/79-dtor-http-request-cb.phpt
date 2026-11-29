--TEST--
Check that running the loop from a destructor at shutdown doesn't call a destroyed EventHttpRequest's freed callback
--SKIPIF--
<?php
if (!class_exists('EventHttpRequest')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
(function () {
	$port = 20000 + ((getmypid() + 2) % 20000);
	$base = new EventBase();
	$x = str_repeat('x', 100);

	$conn = new EventHttpConnection($base, null, '127.0.0.1', $port);
	$req = new EventHttpRequest(function () use ($x) {
		if (strlen($x) !== 100) echo "freed callback called\n";
	});

	// Created after $req, so at shutdown its destructor runs after the EventHttpRequest's
	$flusher = new class($base) {
		function __construct(private $base) {}
		function __destruct() {
			echo "loop\n";
			$this->base->exit(0.5);
			$this->base->loop();
			echo "done\n";
		}
	};

	// Created after $flusher, so its callback is still alive during the loop
	$http = new EventHttp($base);
	$http->bind('127.0.0.1', $port);
	$http->setDefaultCallback(fn($req) => $req->sendReply(200, 'OK'));

	$conn->makeRequest($req, EventHttpRequest::CMD_GET, '/'); // the reply fires $req callback

	// Reference cycle keeps everything alive until the shutdown destructors
	$keep = [$conn, $req, $flusher, $http];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
loop
done
