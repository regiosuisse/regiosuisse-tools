<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
    ])
    // apply upgrade sets matching the installed symfony, doctrine and twig versions
    ->withComposerBased(twig: true, doctrine: true, symfony: true);
