import { Download, ExternalLink } from 'lucide-react';
import { Button, buttonVariants } from '@ordenes/components/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@ordenes/components/card';
import { LogoAndroid, LogoApple } from '@ordenes/components/LogosTiendas';

// URL del APK de Android. Pendiente de definir en el backend: mientras sea null el botón queda deshabilitado.
const URL_APK = null;

const URL_APP_STORE = 'https://apps.apple.com/cl/app/aprobaciones-gv/id6825047535';

const pasosAndroid = [
    'Descarga el archivo APK con el botón de abajo.',
    'Si el teléfono lo pide, permite "Instalar apps de origen desconocido" para el navegador o el administrador de archivos.',
    'Abre el archivo descargado y toca Instalar.',
    'Inicia sesión con el mismo usuario y contraseña de este sistema.',
];

// Descarga de la app móvil Aprobaciones GV: Android por APK e iPhone por la App Store.
export default function AppMovil() {
    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">App Movil</h1>
                <p className="text-sm text-muted-foreground">Instala Aprobaciones GV en tu teléfono.</p>
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <LogoAndroid className="size-5" />
                            Android
                        </CardTitle>
                        <CardDescription>Instalación manual con el archivo APK.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex-1">
                        <ol className="list-decimal space-y-2 pl-5 text-sm">
                            {pasosAndroid.map((paso) => (
                                <li key={paso}>{paso}</li>
                            ))}
                        </ol>
                    </CardContent>
                    <CardFooter>
                        {URL_APK ? (
                            <a href={URL_APK} download className={buttonVariants()}>
                                <Download />
                                Descargar APK
                            </a>
                        ) : (
                            <Button disabled>
                                <Download />
                                Disponible pronto
                            </Button>
                        )}
                    </CardFooter>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <LogoApple className="size-5" />
                            iPhone
                        </CardTitle>
                        <CardDescription>Disponible en la App Store.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex-1">
                        <p className="text-sm">
                            Busca <span className="font-medium">Aprobaciones GV</span> en la App Store o ábrela con el botón de abajo,
                            instálala e inicia sesión con el mismo usuario y contraseña de este sistema.
                        </p>
                    </CardContent>
                    <CardFooter>
                        <a href={URL_APP_STORE} target="_blank" rel="noopener noreferrer" className={buttonVariants()}>
                            <ExternalLink />
                            Abrir en App Store
                        </a>
                    </CardFooter>
                </Card>
            </div>
        </div>
    );
}
