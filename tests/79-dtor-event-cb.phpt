--TEST--
Check that running the loop from a destructor at shutdown doesn't call a destroyed Event's freed callback
--FILE--
<?php
(function () {
	$base = new EventBase();
	$x = str_repeat('x', 100);

	$event = new Event($base, -1, Event::TIMEOUT, function () use ($x) {
		if (strlen($x) !== 100) echo "freed callback called\n";
	});
	$event->add(0);

	// Created after $event, so at shutdown its destructor runs after the Event's
	$flusher = new class($base) {
		function __construct(private $base) {}
		function __destruct() {
			echo "loop\n";
			$this->base->loop(EventBase::LOOP_ONCE);
			echo "done\n";
		}
	};

	// Reference cycle keeps both alive until the shutdown destructors
	$keep = [$event, $flusher];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
loop
done
