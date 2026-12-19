<?php

declare(strict_types=1);

/*
 * Apps that connect to the diary over MCP (routes/ai.php). Other options keep the package's defaults.
 */
return [
    // Where an app may be sent back to after connecting: any secure site, or the writer's own computer.
    'redirect_domains' => ['https://', 'http://localhost', 'http://127.0.0.1'],

    // Desktop editors open themselves through their own link types instead.
    'custom_schemes' => ['cursor', 'vscode'],
];
