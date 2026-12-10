import { NavLink, useLocation, useNavigate } from 'react-router';
import { ChevronsUpDown, LayoutGrid, Loader2, LogOut, Moon, Sun, Users } from 'lucide-react';
import { Avatar, AvatarFallback } from '@core/components/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@core/components/dropdown-menu';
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
    useSidebar,
} from '@core/components/sidebar';
import { useSession } from '@core/context/SessionContext';
import { useCerrarSesion } from '@core/hooks/useCerrarSesion';

// Secciones del Core: ruta, título (también el de la cabecera) e ícono.
export const opcionesMenu = [{ path: '/usuarios', titulo: 'Usuarios', icono: Users }];

// Menú lateral del Core: logo, secciones, vuelta a Sistemas y, abajo, el usuario con tema y cierre de sesión.
// En móvil se abre como panel desde la cabecera.
export default function AppSidebar({ oscuro, cambiarTema }) {
    const { usuario } = useSession();
    const { pathname } = useLocation();
    const navigate = useNavigate();
    const { isMobile, setOpenMobile } = useSidebar();
    const { salir, saliendo } = useCerrarSesion();

    const inicial = usuario?.nombre?.charAt(0).toUpperCase();

    // En móvil el panel se cierra al elegir una opción.
    function alNavegar() {
        if (isMobile) setOpenMobile(false);
    }

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" render={<NavLink to="/usuarios" onClick={alNavegar} />}>
                            <img src="/images/iconoValdivieso.png" alt="Valdivieso" className="size-8 shrink-0 rounded-full bg-white dark:hidden" />
                            <img src="/images/iconoValdiviesoOscuro.png" alt="Valdivieso" className="hidden size-8 shrink-0 rounded-full dark:block" />
                            <div className="grid flex-1 text-left leading-tight">
                                <span className="truncate font-semibold">Administración</span>
                                <span className="truncate text-xs text-muted-foreground">Valdivieso</span>
                            </div>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {opcionesMenu.map((o) => (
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

                <SidebarGroup className="mt-auto">
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    tooltip="Sistemas"
                                    onClick={() => {
                                        alNavegar();
                                        navigate('/home');
                                    }}
                                >
                                    <LayoutGrid />
                                    <span>Sistemas</span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <DropdownMenu>
                            <DropdownMenuTrigger render={<SidebarMenuButton size="lg" />}>
                                <Avatar className="rounded-lg">
                                    <AvatarFallback className="rounded-lg">{inicial}</AvatarFallback>
                                </Avatar>
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-medium">{usuario?.nombre}</span>
                                    <span className="truncate text-xs text-muted-foreground">{usuario?.email}</span>
                                </div>
                                <ChevronsUpDown className="ml-auto size-4" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent side={isMobile ? 'top' : 'right'} align="end" className="min-w-56">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel>
                                        <div className="truncate font-medium text-foreground">{usuario?.nombre}</div>
                                        <div className="truncate text-xs font-normal">{usuario?.email}</div>
                                    </DropdownMenuLabel>
                                </DropdownMenuGroup>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem onClick={() => cambiarTema(!oscuro)}>
                                    {oscuro ? <Sun /> : <Moon />}
                                    {oscuro ? 'Modo claro' : 'Modo oscuro'}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem variant="destructive" disabled={saliendo} onClick={salir}>
                                    {saliendo ? <Loader2 className="animate-spin" /> : <LogOut />}
                                    Cerrar sesión
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarFooter>

            <SidebarRail />
        </Sidebar>
    );
}
