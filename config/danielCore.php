<?php

return [

    'tables' => [
        // Usuarios principales
        'users' => 'user_system_core',
        // Orígenes externos de usuarios
        'user_origin' => 'user_origin',
        // Acciones disponibles del sistema
        'actions' => 'actions',
        // Relación usuarios - acciones
        'user_action' => 'user_action',
        // Departamentos
        'groups' => 'groups',
        // Relación usuarios - departamentos
        'user_group' => 'user_group',
        //tokens de sesion para laravel
        'sessions' => 'sessions',
        //cada accion pertenece a un sistema
        'systems' => 'systems',
        
        'personal_access_tokens' => 'personal_access_tokens',
        'dispositivos' => 'dispositivos',
        //apps moviles que reciben push (dispositivos y notificaciones se asocian a una app)
        'apps' => 'apps',
        //bandeja de notificaciones de cada usuario por app
        'notificaciones' => 'notificaciones',
        //logs de acciones de usuarios, compartida por todos los sistemas
        'logs' => 'logs',
    ],

];