<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Core\Providers\CoreServiceProvider::class,
    App\App_ordenes\Providers\AppOcServieProvider::class,
    App\App_gastos\Providers\AppGastosServiceProvider::class,
];
