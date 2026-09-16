<?php

namespace App\Core\Service;

class MenuService
{
    // puedes meter tantos submenus como se te de la gana
    // la vista se encarga
    
    private array $menu = [
        'web' => [
            [
                'action_id' => 2,
                'label' => 'Usuarios',
                'route' => '/usuarios',
                'permiso' => false,
                'child' => [
                    [
                        'action_id' => 3,
                        'label' => 'Prueba',
                        'route' => '/hola',
                        'permiso' => false,
                        'child' => [

                        ]
                    ],
                ]
            ],
        ],

        'app' => [
            [
                'action_id' => 20,
                'label' => 'Ordenes',
                'route' => '/home',
                'permiso' => false,
                'child' => [

                ]
            ],
        ],
    ];

    public function getMenu(array $permisos): array
    {
        $menu = $this->menu;
        $permisosIds = array_column($permisos, 'id');
        foreach ($menu as &$seccion) {
            $this->resolverPermisos($seccion, $permisosIds);
        }

        unset($seccion);

        return $menu;
    }

    private function resolverPermisos(array &$seccion, array $permisos): void
    {
        foreach ($seccion as &$item) {
            $item['permiso'] = in_array(
                $item['action_id'],
                $permisos,
                true
            );

            if (!empty($item['child'])) {
                $this->resolverPermisos(
                    $item['child'],
                    $permisos
                );
            }
        }

        unset($item);
    }
}