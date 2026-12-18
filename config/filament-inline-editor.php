<?php

return [
    'route_prefix' => 'filament-inline-editor',
    'middleware' => ['web', 'auth', 'throttle:30,1'],
    'query_param' => 'edit',
    'max_plain_length' => 2000,
    'max_rich_length' => 200000,
    'models' => [],
];
