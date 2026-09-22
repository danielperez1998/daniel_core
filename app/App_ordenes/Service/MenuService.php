<?php

namespace App\App_ordenes\Service;


class MenuService
{
    // puedes meter tantos submenus como se te de la gana
    // la vista se encarga
    
    private array $menuWeb = [];

    private $menuApi = [];

    private $firstWebRoute = null;

    private $firstApiRoute = null;

    public function __construct(
        private array $permisos
    ) {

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

            if($firstRoute == null){
                if($item['permiso']){
                    $firstRoute = [
                        'action_id' => $item['action_id'],
                        'label' => $item['label'],
                        'route' => $item['route'],
                        'permiso' => $item['permiso'],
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