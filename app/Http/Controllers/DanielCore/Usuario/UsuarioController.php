<?php

namespace App\Http\Controllers\DanielCore\Usuario;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DanielCore\Usuario;
use Illuminate\Support\Facades\Log;

class UsuarioController extends Controller
{
    //s

    public function viewCrudUsuario(){
        Log::info("llego usuarios");
        $modelUsuario = new Usuario();
        $origins = $modelUsuario->getAllOrigin();    
        return view('DanielCore.Usuario.usuario',[
            'arrOrigin' => $origins
        ]);
    }
}
