import { Outlet, useLocation } from 'react-router';
import { Separator } from '@core/components/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@core/components/sidebar';
import { Toaster } from '@core/components/sonner';
import { TooltipProvider } from '@core/components/tooltip';
import { useTema } from '@core/hooks/useTema';
import AppSidebar, { opcionesMenu, opcionInicio } from './AppSidebar';

// Layout del selector de sistemas y de las secciones del Core: menú lateral, cabecera con el título y el contenido.
// El tema vive aquí para que el menú y los avisos (Toaster) usen el mismo.
export default function MainLayout() {
    const { pathname } = useLocation();
    const { oscuro, cambiarTema } = useTema();
    const titulo = [opcionInicio, ...opcionesMenu].find((o) => pathname.startsWith(o.path))?.titulo ?? '';

    return (
        <TooltipProvider>
            <SidebarProvider>
                <AppSidebar oscuro={oscuro} cambiarTema={cambiarTema} />
                {/* min-w-0: sin esto una tabla ancha estira el contenido y el scroll horizontal se va a la página */}
                <SidebarInset className="min-w-0">
                    <header className="sticky top-0 z-10 flex h-14 shrink-0 items-center gap-2 border-b bg-card/95 px-4 backdrop-blur">
                        <SidebarTrigger className="-ml-1" />
                        <Separator orientation="vertical" className="mr-2 data-vertical:h-4 data-vertical:self-center" />
                        <span className="text-sm font-medium">{titulo}</span>
                    </header>
                    <div className="flex-1 p-4 sm:p-6">
                        <Outlet />
                    </div>
                </SidebarInset>
            </SidebarProvider>
            {/* Avisos de todas las vistas: toast.success(...) / toast.error(...) desde 'sonner' */}
            <Toaster position="bottom-right" theme={oscuro ? 'dark' : 'light'} />
        </TooltipProvider>
    );
}
