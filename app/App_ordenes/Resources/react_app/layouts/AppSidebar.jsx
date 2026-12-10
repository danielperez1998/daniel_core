import { useState } from 'react';
import { matchRoutes, useLocation, useNavigate } from 'react-router';
import { ClipboardCheck, House, Loader2, LogOut, Moon, Smartphone, Sun } from 'lucide-react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@ordenes/components/alert-dialog';
import { Avatar, AvatarFallback } from '@ordenes/components/avatar';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    SidebarSeparator,
    useSidebar,
} from '@ordenes/components/sidebar';
import { Spinner } from '@ordenes/components/spinner';
import { useSession } from '@ordenes/context/SessionContext';
import { useCerrarSesion } from '@ordenes/hooks/useCerrarSesion';

// Opciones del menú: son vistas de esta spa. La ruta es la del router (relativa a /app-oc/ordenes).
// activaEn: patrones del router donde la opción queda marcada (Ordenes: la lista y el detalle de una orden).
// Para una vista nueva: agregar aquí la opción y su ruta en router.jsx.
const opciones = [
    { label: 'Ordenes', ruta: '/', icono: ClipboardCheck, activaEn: ['/', '/:idOc'] },
    { label: 'App Movil', ruta: '/app-movil', icono: Smartphone, activaEn: ['/app-movil'] },
];

// Patrones de todas las opciones. matchRoutes los ordena igual que el router (rutas fijas antes que :idOc),
// así en /app-movil queda marcada solo App Movil y no también Ordenes.
const patronesMenu = opciones.flatMap((opcion) => opcion.activaEn.map((path) => ({ path, opcion })));

function opcionActiva(pathname) {
    return matchRoutes(patronesMenu, pathname)?.[0].route.opcion;
}

// Menú lateral del módulo: logo, opciones y, abajo, el usuario con tema, vuelta a Sistemas y cierre de sesión.
// Las opciones navegan dentro de la spa, sin recarga; Volver y Cerrar sesión salen de ella con carga completa.
// En móvil se abre como panel desde la cabecera; colapsado quedan solo los íconos.
export default function AppSidebar({ oscuro, cambiarTema }) {
    const { usuario } = useSession();
    const { salir, saliendo } = useCerrarSesion();
    const [confirmandoSalida, setConfirmandoSalida] = useState(false);
    const navigate = useNavigate();
    const { pathname } = useLocation();
    const { isMobile, setOpenMobile } = useSidebar();
    const activa = opcionActiva(pathname);

    function ir(ruta) {
        navigate(ruta);
        if (isMobile) setOpenMobile(false);
    }

    const inicial = usuario?.nombre?.charAt(0).toUpperCase();

    return (
        <>
            <Sidebar collapsible="icon">
                {/* h-14 y borde inferior: queda alineada con la cabecera del contenido */}
                <SidebarHeader className="h-14 flex-row items-center gap-2 border-b border-sidebar-border px-3 group-data-[collapsible=icon]:px-2">
                    <img src="/images/iconoValdivieso.png" alt="Valdivieso" className="size-8 shrink-0 rounded-full bg-white dark:hidden" />
                    <img src="/images/iconoValdiviesoOscuro.png" alt="Valdivieso" className="hidden size-8 shrink-0 rounded-full dark:block" />
                    <span className="truncate font-semibold group-data-[collapsible=icon]:hidden">Órdenes de compra</span>
                </SidebarHeader>

                <SidebarContent>
                    <SidebarGroup>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {opciones.map((opcion) => (
                                    <SidebarMenuItem key={opcion.ruta}>
                                        <SidebarMenuButton tooltip={opcion.label} isActive={opcion === activa} onClick={() => ir(opcion.ruta)}>
                                            <opcion.icono />
                                            <span>{opcion.label}</span>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ))}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                </SidebarContent>

                <SidebarFooter>
                    <SidebarSeparator className="mx-0" />
                    <div className="flex items-center gap-2 px-2 py-1.5 group-data-[collapsible=icon]:px-0">
                        <Avatar>
                            <AvatarFallback className="bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">{inicial}</AvatarFallback>
                        </Avatar>
                        <div className="grid flex-1 text-left text-sm leading-tight group-data-[collapsible=icon]:hidden">
                            <span className="truncate font-medium">{usuario?.nombre}</span>
                            <span className="truncate text-xs text-muted-foreground">{usuario?.email}</span>
                        </div>
                    </div>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip={oscuro ? 'Modo claro' : 'Modo oscuro'} onClick={() => cambiarTema(!oscuro)}>
                                {oscuro ? <Sun /> : <Moon />}
                                <span>{oscuro ? 'Modo claro' : 'Modo oscuro'}</span>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Volver" onClick={() => window.location.assign('/core/app/home')}>
                                <House />
                                <span>Volver</span>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton tooltip="Cerrar sesión" disabled={saliendo} onClick={() => setConfirmandoSalida(true)}>
                                {saliendo ? <Loader2 className="animate-spin" /> : <LogOut />}
                                <span>Cerrar sesión</span>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarFooter>

                <SidebarRail />
            </Sidebar>

            <AlertDialog open={confirmandoSalida} onOpenChange={(abierto) => !abierto && !saliendo && setConfirmandoSalida(false)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Cerrar sesión</AlertDialogTitle>
                        <AlertDialogDescription>¿Está seguro de cerrar la sesión?</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={saliendo}>Cancelar</AlertDialogCancel>
                        <AlertDialogAction variant="destructive" disabled={saliendo} onClick={salir}>
                            {saliendo && <Spinner />}
                            Cerrar sesión
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}
