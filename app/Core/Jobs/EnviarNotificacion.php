<?php

namespace App\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use App\Core\Models\Notificacion;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;

// Envia una notificacion ya registrada en la tabla (ver Notificacion::registrar).
// Los modulos no despachan este job directamente: registran la notificacion y Core la envia.
// Al terminar el proceso se marca fecha_enviada, haya o no dispositivos y aunque algun envio falle.
class EnviarNotificacion implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $idNotificacion,
    ) {
    }

    public function handle(): void
    {
        $modelNotificacion = new Notificacion();

        $notificacion = $modelNotificacion->getNotificacionById($this->idNotificacion);
        if(!$notificacion){
            \Log::warning('EnviarNotificacion: notificacion no existe', [
                'id' => $this->idNotificacion,
            ]);
            return;
        }

        // ya procesada
        if($notificacion->fecha_enviada !== null){
            return;
        }

        $data = json_decode($notificacion->data ?? '{}', true) ?: [];

        $dispositivos = $modelNotificacion->getDispositivos($notificacion->fk_user, $notificacion->fk_app);

        foreach ($dispositivos as $disp) {
            try {
                $message = CloudMessage::new()
                    ->withToken($disp->token)
                    ->withNotification([
                        'title' => $notificacion->title,
                        'body'  => $notificacion->body,
                    ])
                    // se envia siempre, aunque este vacia
                    ->withData($data)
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
                    'error'        => $error,
                    'notificacion' => $this->idNotificacion,
                    'token'        => $disp->token,
                ]);

                if (str_contains($error, 'NotRegistered') || str_contains($error, 'UNREGISTERED')) {
                    $modelNotificacion->eliminarDispositivo($disp->id);
                }
            }
        }

        $modelNotificacion->marcarEnviada($this->idNotificacion);
    }
}
