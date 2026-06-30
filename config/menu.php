<?php

$prefix = 'nawasara-uptime';

return [
    [
        'workspace' => 'monitoring',
        'label'     => 'Monitoring',
        'icon'      => 'lucide-activity',
        'url'       => '',
        'permission' => 'uptime.monitor.view',
        'group'     => 'Operasional',
        'submenu'   => [
            [
                'label'      => 'Uptime Monitor',
                'icon'       => 'lucide-heart-pulse',
                'url'        => url($prefix . '/monitors'),
                'permission' => 'uptime.monitor.view',
                'navigate'   => true,
            ],
        ],
    ],
];
