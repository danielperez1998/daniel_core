import { useRef } from 'react';
import { Eye, EyeOff } from 'lucide-react';
import { Button } from '@core/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@core/components/card';
import { Input } from '@core/components/input';
import { Label } from '@core/components/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@core/components/select';
import { Spinner } from '@core/components/spinner';
import { Switch } from '@core/components/switch';
import { useLogin } from './useLogin';

// Login de todos los sistemas: origen, usuario y contraseña. Va fuera de MainLayout (no hay sesión).
export default function Login() {
    const l = useLogin();
    const passRef = useRef(null);

    return (
        <div className="flex min-h-screen">
            <div className="flex flex-1 items-center justify-center p-4">
                <Card className="w-full max-w-sm shadow-lg">
                    <CardHeader>
                        <img src="/images/logoFullHdNoFake.png" alt="Logo" className="dark:hidden" />
                        <img src="/images/logoFullHdNoFakeDark.png" alt="Logo" className="hidden dark:block" />
                        <CardTitle className="mt-2 text-xl">Iniciar sesión</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            className="flex flex-col gap-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                l.enviar();
                            }}
                        >
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="origen">Origen</Label>
                                <Select items={l.origenes} value={l.origen} onValueChange={l.setOrigen} disabled={l.cargandoOrigenes}>
                                    <SelectTrigger id="origen" className="w-full">
                                        <SelectValue placeholder={l.cargandoOrigenes ? 'Cargando...' : 'Selecciona un origen'} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {l.origenes.map((o) => (
                                            <SelectItem key={o.value} value={o.value}>
                                                {o.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="login">Email o usuario</Label>
                                <Input
                                    id="login"
                                    placeholder="Usuario"
                                    autoComplete="username"
                                    value={l.login}
                                    onChange={(e) => l.setLogin(e.target.value)}
                                    onKeyDown={(e) => {
                                        // Enter en el usuario pasa a la contraseña, como el login anterior.
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            passRef.current?.select();
                                        }
                                    }}
                                />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="pass">Contraseña</Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="pass"
                                        ref={passRef}
                                        type={l.verPass ? 'text' : 'password'}
                                        placeholder="Contraseña"
                                        autoComplete="current-password"
                                        value={l.pass}
                                        onChange={(e) => l.setPass(e.target.value)}
                                    />
                                    <Button type="button" variant="outline" size="icon" onClick={() => l.setVerPass(!l.verPass)}>
                                        {l.verPass ? <EyeOff /> : <Eye />}
                                        <span className="sr-only">{l.verPass ? 'Ocultar contraseña' : 'Ver contraseña'}</span>
                                    </Button>
                                </div>
                            </div>

                            <Label className="font-normal">
                                <Switch checked={l.oscuro} onCheckedChange={l.cambiarTema} />
                                Modo oscuro
                            </Label>

                            {l.error && <p className="text-sm text-destructive">{l.error}</p>}

                            <Button type="submit" className="w-full" disabled={l.entrando || !l.origen}>
                                {l.entrando && <Spinner />}
                                Entrar
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>

            {/* Foto lateral solo en pantallas grandes */}
            <div className="sticky top-0 hidden h-screen w-2/5 overflow-hidden lg:block">
                <img src="/images/champagne.png" alt="" className="size-full object-cover" />
            </div>
        </div>
    );
}
