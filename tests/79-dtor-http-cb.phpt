--TEST--
Check that running the loop from a destructor at shutdown doesn't call a destroyed EventHttp's freed callback
--SKIPIF--
<?php
if (!class_exists('EventHttp')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
(function () {
	$port = 20000 + ((getmypid() + 1) % 20000);
	$base = new EventBase();
	$x = str_repeat('x', 100);

	$http = new EventHttp($base);
	$http->bind('127.0.0.1', $port);
	$http->setDefaultCallback(function () use ($x) {
		if (strlen($x) !== 100) echo "freed callback called\n";
	});

	// Created after $http, so at shutdown its destructor runs after the EventHttp's
	$flusher = new class($base, $port) {
		function __construct(private $base, private $port) {}
		function __destruct() {
			echo "loop\n";
			$client = stream_socket_client("tcp://127.0.0.1:{$this->port}");
			fwrite($client, "GET / HTTP/1.0\r\n\r\n"); // fires $http callback
			$this->base->exit(0.5);
			$this->base->loop();
			echo "done\n";
		}
	};

	// Reference cycle keeps both alive until the shutdown destructors
	$keep = [$http, $flusher];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
loop
done
