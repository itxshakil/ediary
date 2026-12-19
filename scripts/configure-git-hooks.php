<?php

declare(strict_types=1);

// Commit checks are for developers. Servers install without dev packages, and some block exec().
if (getenv('COMPOSER_DEV_MODE') === '0' || ! function_exists('exec')) {
    return;
}

exec('git config core.hooksPath .hooks');

if (PHP_OS_FAMILY !== 'Windows') {
    @chmod(__DIR__ . '/../.hooks/pre-commit', 0755);
}
