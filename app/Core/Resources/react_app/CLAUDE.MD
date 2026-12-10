react del modulo Core (SPA en /core/app, basename del router).

toda ruta GET que sirva la vista core::Spa.app responde con header Cache-Control: no-store, private
y context/SessionContext.jsx recarga en pageshow con event.persisted: asi volver atras no muestra estado viejo del bfcache.

paquete cn v0.5.2 ya no necesita el tailwind-merge ni clsx.

laravel ya maneja la sesion este react solo maneja este modulo
si creas funciones aqui que necesiten un endpoint el endpoint se hace por separado, basicamente si trabajas aqui tu trabajo no sale de este espacio
este es el patron de archivos todo se ajusta, no quiero que te pongas a crear carpetas y tipos de archivo nuevos

aislamiento entre modulos:
- los componentes de shadcn (components/) y el estilo (app.css: variables :root/.dark, @theme) son solo de este modulo.
  un cambio de color o de variables css no debe llegar a otro modulo.
- nunca importar css, componentes, hooks ni nada de la carpeta react de otro modulo; solo el alias @core.
- las librerias npm (react, react-router, @base-ui/react, @tanstack/react-query, sonner, lucide-react, cn...) son compartidas:
  npm workspaces (raiz: "workspaces": ["app/*/Resources/react_app"]) las instala todas en el node_modules de la raiz.
- react_app/package.json (core-react-app) existe solo porque shadcn lo exige en el -c; no se crea node_modules aqui.
  shadcn puede anotar en el las dependencias de los componentes que agrega; las librerias base van en el package.json de la raiz.
- shadcn con Base UI (components.json style "base-vega"), no radix.
- agregar componentes shadcn desde la raiz: npx shadcn add <componente> -c app/Core/Resources/react_app

datos del servidor con TanStack Query (@tanstack/react-query v5, QueryClient en app.jsx):
- services/: solo las llamadas apiClient(...) a los endpoints, una funcion por endpoint.
- hooks/: queries y mutations que usan varias vistas (queryKey/queryFn y useMutation que invalidan o corrigen la cache).
- views/X/useX.js: el estado de la vista; usa useQuery/useMutation (o los de hooks/) y no llama a fetch directo.
- apiClient lanza un Error con status: el retry del QueryClient no reintenta los 4xx.

react_app/
├── main.jsx
├── app.jsx
├── router.jsx
├── layouts/
├── context/              // sesión
├── services/
│   ├── apiClient.js
│   └── usuariosService.js
├── components/           // reutilizables (shadcn de este modulo)
├── hooks/                // reutilizables
├── utils/                // funciones generales
└── views/
    └── Usuarios/
        ├── Usuarios.jsx        // vista
        ├── useUsuarios.js      // hook: estado, carga, actualización,
        │                       // y las funciones de cruce, agrupamiento
        │                       // y validación arriba del hook
        └── UsuarioItem.jsx     // componente solo de esta vista
