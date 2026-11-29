--TEST--
Check that running the loop from a destructor at shutdown doesn't call a destroyed EventBufferEvent's freed callback
--FILE--
<?php
(function () {
	$base = new EventBase();
	$x = str_repeat('x', 100);

	[$a, $b] = EventBufferEvent::createPair($base);
	$b->setCallbacks(function () use ($x) {
		if (strlen($x) !== 100) echo "freed callback called\n";
	}, null, null);
	$b->enable(Event::READ);

	// Created after $b, so at shutdown its destructor runs after the EventBufferEvent's
	$flusher = new class($base, $a) {
		function __construct(private $base, private $a) {}
		function __destruct() {
			echo "loop\n";
			$this->a->write('x'); // fires $b read callback
			$this->base->loop(EventBase::LOOP_ONCE);
			echo "done\n";
		}
	};

	// Reference cycle keeps everything alive until the shutdown destructors
	$keep = [$a, $b, $flusher];
	$keep[] = &$keep;
})();
echo "end\n";
?>
--EXPECT--
end
loop
done
