--TEST--
Check for issue #69 - handling event callback call failure in PHP version before 8.2.0
--SKIPIF--
<?php
if (PHP_VERSION_ID >= 80200 || PHP_VERSION_ID < 80000) {
	die("skip only for PHP 8 version before 8.2.0");
}
?>
--FILE--
<?php
$eventBaseClass = EVENT_NS . '\\EventBase';
$eventClass = EVENT_NS . '\\Event';

echo "timer/RuntimeException\n";
$base = new $eventBaseClass();
$timer = new $eventClass($base, -1, $eventClass::TIMEOUT, function () use ($base) {
    static $counter = 0;
    if (++$counter > 10) {
        $base->stop();
    }

    throw new RuntimeException("Timer");
});
$timer->addTimer(0);
try {
    $base->loop();
} catch (RuntimeException $e) {
    printf("Caught %s: %s\n", get_class($e), $e->getMessage());
}

echo "event/RuntimeException\n";
// Socket: always writable and watchable by every libevent backend (unlike files/stdio on Windows)
list($stream, $_) = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
stream_set_blocking($stream, false);
$event = new $eventClass($base, $stream, Event::WRITE|Event::PERSIST, function () use ($base) {
    static $counter = 0;
    if (++$counter > 10) {
        $base->stop();
    }
    throw new RuntimeException('Stream watcher');
});
$event->add();
try {
    $base->loop();
} catch (RuntimeException $e) {
    printf("Caught %s: %s\n", get_class($e), $e->getMessage());
}

echo "event/exit\n";
// Socket: always writable and watchable by every libevent backend (unlike files/stdio on Windows)
list($stream, $_) = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
stream_set_blocking($stream, false);
$event = new $eventClass($base, $stream, Event::WRITE|Event::PERSIST, function () use ($base) {
    static $counter = 0;
    if (++$counter > 10) {
        $base->stop();
    }
    exit("exit()\n");
});
$event->add();
try {
    $base->loop();
} catch (RuntimeException $e) {
    printf("Caught %s: %s\n", get_class($e), $e->getMessage());
}

?>
--EXPECTF--
timer/RuntimeException
Caught RuntimeException: Timer
event/RuntimeException

Warning: EventBase::loop(): Failed to invoke callback, breaking the loop%a
Caught RuntimeException: Stream watcher
event/exit
exit()

Warning: EventBase::loop(): Failed to invoke callback, breaking the loop%a
