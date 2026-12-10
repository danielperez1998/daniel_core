import { useState } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router';
import { House, LayoutGrid, Loader2, LogOut, Moon, Sun, Users } from 'lucide-react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@core/components/alert-dialog';
import { Avatar, AvatarFallback } from '@core/components/avatar';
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
} from '@core/components/sidebar';
import { Spinner } from '@core/components/spinner';
import { useSession } from '@core/context/SessionContext';
import { useCerrarSesion } from '@core/hooks/useCerrarSesion';

// Secciones del Core: ruta, título (también el de la cabecera) e ícono.
export const opcionesMenu = [{ path: '/usuarios', titulo: 'Usuarios', icono: Users }];

// Opción única del menú en el selector de sistemas (Home).
export const opcionInicio = { path: '/home', titulo: 'Sistemas', icono: LayoutGrid };

// Menú lateral del Core: logo, secciones y, abajo, el usuario con tema, vuelta a Sistemas y cierre de sesión.
// En el Home muestra solo "Sistemas" y no tiene "Volver".
// En móvil se abre como panel desde la cabecera; colapsado quedan solo los íconos.
export default function AppSidebar({ oscuro, cambiarTema }) {
    const { usuario } = useSession();
    const { pathname } = useLocation();
    const navigate = useNavigate();
    const { isMobile, setOpenMobile } = useSidebar();
    const { salir, saliendo } = useCerrarSesion();
    const [confirmandoSalida, setConfirmandoSalida] = useState(false);

    const inicial = usuario?.nombre?.charAt(0).toUpperCase();
    const enInicio = pathname.startsWith(opcionInicio.path);
    const opciones = enInicio ? [opcionInicio] : opcionesMenu;

    // En móvil el panel se cierra al elegir una opción.
    function alNavegar() {
        if (isMobile) setOpenMobile(false);
    }

    return (
        <>
            <Sidebar collapsible="icon">
                {/* h-14 y borde inferior: queda alineada con la cabecera del contenido */}
                <SidebarHeader className="h-14 flex-row items-center gap-2 border-b border-sidebar-border px-3 group-data-[collapsible=icon]:px-2">
                    <img src="/images/iconoValdivieso.png" alt="Valdivieso" className="size-8 shrink-0 rounded-full bg-white dark:hidden" />
                    <img src="/images/iconoValdiviesoOscuro.png" alt="Valdivieso" className="hidden size-8 shrink-0 rounded-full dark:block" />
                    <span className="truncate font-semibold group-data-[collapsible=icon]:hidden">
                        {enInicio ? 'Sistemas' : 'Administración'}
                    </span>
                </SidebarHeader>

                <SidebarContent>
                    <SidebarGroup>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {opciones.map((o) => (
                                    <SidebarMenuItem key={o.path}>
                                        <SidebarMenuButton
                                            tooltip={o.titulo}
                                            isActive={pathname.startsWith(o.path)}
                                            render={<NavLink to={o.path} onClick={alNavegar} />}
                                        >
                                            <o.icono />
                                            <span>{o.titulo}</span>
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
                        {!enInicio && (
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    tooltip="Volver"
                                    onClick={() => {
                                        alNavegar();
                                        navigate('/home');
                                    }}
                                >
                                    <House />
                                    <span>Volver</span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        )}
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
