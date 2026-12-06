<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ray\ObjectGrapher\FakeModule;
use Ray\ObjectGrapher\ObjectGrapher;

$grapher = new ObjectGrapher(
    sourceUrl: 'https://github.com/ray-di/Ray.ObjectGrapher/blob/master',
    rootDir: dirname(__DIR__, 2),
);
file_put_contents(dirname(__DIR__, 2) . '/docs/object-graph.dot', $grapher(new FakeModule()));
