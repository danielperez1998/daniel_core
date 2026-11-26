<?php

namespace App\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Core\Models\Notificacion;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;

// Los modulos despachan este job indicando a que app debe llegar la notificacion.
// Core la guarda en la bandeja del usuario y envia el push a sus dispositivos de esa app.
class EnviarNotificacion implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $fk_user,
        public string $codigoApp,
        public string $titulo,
        public string $cuerpo,
    ) {
    }

    public function handle(): void
    {
        $modelNotificacion = new Notificacion();

        $app = $modelNotificacion->getAppByCodigo($this->codigoApp);
        if(!$app){
            \Log::warning('EnviarNotificacion: app no valida', [
                'app'     => $this->codigoApp,
                'fk_user' => $this->fk_user,
            ]);
            return;
        }

        $modelNotificacion->guardar($this->fk_user, $app->id, $this->titulo, $this->cuerpo);

        $dispositivos = $modelNotificacion->getDispositivos($this->fk_user, $app->id);

        foreach ($dispositivos as $disp) {
            try {
                $message = CloudMessage::new()
                    ->withToken($disp->token)
                    ->withNotification([
                        'title' => $this->titulo,
                        'body'  => $this->cuerpo,
                    ])
                    // Android
                    ->withAndroidConfig([
                        'priority' => 'high',
                    ])
                    // iOS
                    ->withApnsConfig([
                        'headers' => [
                            'apns-priority' => '10',
                        ],
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                            ],
                        ],
                    ]);

                Firebase::messaging()->send($message);

            } catch (\Throwable $e) {
                $error = $e->getMessage();

                \Log::warning('No se pudo enviar notificación FCM', [
                    'error'      => $error,
                    'app'        => $this->codigoApp,
                    'token'      => $disp->token,
                ]);

                if (str_contains($error, 'NotRegistered') || str_contains($error, 'UNREGISTERED')) {
                    $modelNotificacion->eliminarDispositivo($disp->id);
                }
            }
        }
    }
}
