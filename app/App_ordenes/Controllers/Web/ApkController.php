<?php

namespace App\App_ordenes\Controllers\Web;

class ApkController
{

    public function descargarApk(){

        $path = storage_path('app/private/apk/aprobaciones_gv.apk');

        if(!is_file($path)){
            return response()->view('core::Error.error_view', [
                'title' => 'APK no disponible',
                'message' => 'El instalador de la aplicación no está disponible en este momento.',
                'backUrl' => route('home'),
                'backText' => 'Volver al inicio',
                'code' => 404,
            ], 404);
        }

        return response()->download($path, 'aprobaciones_gv.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
