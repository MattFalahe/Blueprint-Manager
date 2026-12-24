<?php

return [
    'blueprint-manager' => [
        'name'          => 'Blueprint Manager',
        'label'         => 'blueprint-manager::menu.main_level',
        'plural'        => true,
        'icon'          => 'fas fa-clipboard-list',
        'route_segment' => 'blueprint-manager',
        'permission'    => 'blueprint-manager.view',
        'entries'       => [
            [
                'name'  => 'Blueprint Library',
                'label' => 'blueprint-manager::menu.library',
                'icon'  => 'fas fa-book',
                'route' => 'blueprint-manager.library',
                'permission' => 'blueprint-manager.view',
            ],
            [
                'name'  => 'Requests',
                'label' => 'blueprint-manager::menu.requests',
                'icon'  => 'fas fa-inbox',
                'route' => 'blueprint-manager.requests',
                'permission' => ['blueprint-manager.request', 'blueprint-manager.stock'],
            ],
            [
                'name'  => 'Stock',
                'label' => 'blueprint-manager::menu.stock',
                'icon'  => 'fas fa-boxes',
                'route' => 'blueprint-manager.stock',
                'permission' => 'blueprint-manager.stock',
            ],
            [
                'name'  => 'Statistics',
                'label' => 'blueprint-manager::menu.statistics',
                'icon'  => 'fas fa-chart-line',
                'route' => 'blueprint-manager.statistics',
                'permission' => 'blueprint-manager.handle',
            ],
            [
                'name'  => 'Programmes',
                'label' => 'blueprint-manager::menu.programmes',
                'icon'  => 'fas fa-tags',
                'route' => 'blueprint-manager.programmes',
                'permission' => 'blueprint-manager.programmes',
            ],
            [
                'name'  => 'Diagnostics',
                'label' => 'blueprint-manager::menu.diagnostics',
                'icon'  => 'fas fa-stethoscope',
                'route' => 'blueprint-manager.diagnostic',
                'permission' => 'global.superuser',
            ],
            [
                'name'  => 'Settings',
                'label' => 'blueprint-manager::menu.settings',
                'icon'  => 'fas fa-cog',
                'route' => 'blueprint-manager.settings',
                'permission' => 'blueprint-manager.settings',
            ],
            [
                'name'  => 'Help & Documentation',
                'label' => 'blueprint-manager::menu.help',
                'icon'  => 'fas fa-question-circle',
                'route' => 'blueprint-manager.help',
                'permission' => 'blueprint-manager.view',
            ],
        ]
    ]
];
