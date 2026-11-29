--TEST--
Check that running the loop from a destructor at shutdown doesn't call a destroyed EventListener's freed callback
--SKIPIF--
<?php
if (!class_exists('EventListener')) die("skip Event extra functions are disabled");
?>
--FILE--
<?php
(function () {
	$port = 20000 + (getmypid() % 20000);
	$base = new EventBase();
	$x = str_repeat('x', 100);

	$listener = new EventListener($base, function () use ($x) {
		if (strlen($x) !== 100) echo "freed callback called\n";
	}, null, EventListener::OPT_REUSEABLE, -1, "127.0.0.1:$port");

	// Created after $listener, so at shutdown its destructor runs after the EventListener's
	$flusher = new class($base, $port) {
		function __construct(private $base, private $port) {}
		function __destruct() {
			echo "loop\n";
			$client = stream_socket_client("tcp://127.0.0.1:{$this->port}"); // fires $listener callback
			$this->base->exit(0.5);
			$this->base->loop();
			echo "done\n";
		}
	};

	// Reference cycle keeps both alive until the shutdown destructors
	$keep = [$listener, $flusher];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
loop
done
