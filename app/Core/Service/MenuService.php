<?php

namespace App\Core\Service;


class MenuService
{
    // puedes meter tantos submenus como se te de la gana
    // la vista se encarga
    
    private array $menuWeb = [
        [
            'action_id' => 2,
            'label' => 'Usuarios',
            'route' => '/usuarios',
            'permiso' => false,
            'current_id' => false,
            'child' => [
                [
                    'action_id' => 3,
                    'label' => 'Prueba',
                    'route' => '/hola',
                    'permiso' => false,
                    'current_id' => false,
                    'child' => [

                    ]
                ],
            ]
        ],
        [
            'action_id' => 1,
            'label' => '1',
            'route' => '/usuarios',
            'permiso' => false,
            'current_id' => false,
            'child' => [
                [
                    'action_id' => 4,
                    'label' => '2',
                    'route' => '/hola',
                    'permiso' => false,
                    'current_id' => false,
                    'child' => [
                        [
                            'action_id' => 5,
                            'label' => 'f',
                            'route' => '/hola',
                            'permiso' => false,
                            'current_id' => false,
                            'child' => []                            
                        ],
                        [
                            'action_id' => 6,
                            'label' => 'f',
                            'route' => '/hola',
                            'permiso' => false,
                            'current_id' => false,
                            'child' => []                            
                        ],



                    ]
                ],
            ]
        ],
    ];

    private $menuApi = [
        [
            'action_id' => 20,
            'label' => 'Ordenes',
            'route' => '/home',
            'permiso' => false,
            'current_id' => false,
            'child' => [

            ]
        ],
    ];

    private $firstWebRoute = null;

    private $firstApiRoute = null;
    
    private ?int $currentActionId = null;
    
    public function __construct(
        private array $permisos,
        ?int $currentActionId = null,
    ) {
        
        $this->currentActionId = $currentActionId;

        $permisosIds = array_column($permisos, 'id');

        $this->resolverPermisos($this->menuApi, $permisosIds,$this->firstApiRoute);

        $this->resolverPermisos($this->menuWeb, $permisosIds,$this->firstWebRoute);

    }

    public function getfirstWebRoute(){
        return $this->firstWebRoute;
    }
    public function getfirstApiRoute(){
        return $this->firstApiRoute;
    }    

    public function getMenuApi(): array
    {
        return $this->menuApi;
    }

    public function getMenuWeb(): array
    {
        return $this->menuWeb;
    }

    private function resolverPermisos(array &$seccion, array $permisos,&$firstRoute): void{
        foreach ($seccion as &$item) {

            $item['permiso'] = in_array(
                $item['action_id'],
                $permisos,
                true
            );

            if($item['action_id'] == $this->currentActionId){
                $item['current_id'] = true;
            }

            if($firstRoute == null){
                if($item['permiso']){
                    $firstRoute = [
                        'action_id' => $item['action_id'],
                        'label' => $item['label'],
                        'route' => $item['route'],
                        'permiso' => $item['permiso'],
                        'current_id' => $item['current_id'],
                    ];
                }
            }

            if (!empty($item['child'])) {
                $this->resolverPermisos(
                    $item['child'],
                    $permisos,
                    $firstRoute
                );
            }

        }

        unset($item);
    }

}