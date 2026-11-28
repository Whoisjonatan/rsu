# RSU Reciclaje

Sistema informático para el proyecto de reciclaje del área de RSU — Escuela de Ingeniería de
Sistemas y Computación, USAT.

**Todo el backend vive en esta carpeta:** el panel web (vistas Blade) y el API REST que consume
la app móvil Android (repositorio aparte, `rsu_app`). No hay un front web aparte que levantar.

```
rsu/                       Laravel 12 + Eloquent + Blade + Alpine.js + Tailwind 4
  ├── resources/views/     El panel web
  ├── routes/web.php       Pantallas, con sesión por cookie
  └── routes/api.php       API REST para la app móvil, con token Bearer de Sanctum
```

Hay dos formas de levantarlo: **con Laragon** (para desarrollar) o **con Docker** (sin instalar
PHP ni MySQL).

## Opción A: con Laragon

### Requisitos

- [Laragon](https://laragon.org/) con PHP 8.2+, Composer y MySQL 8
- Node.js 20.19+ o 22.12+ (lo pide Vite 7; solo para compilar estilos y JavaScript)
- Git

### Pasos (solo la primera vez)

1. **Clonar** el repositorio dentro de `C:\laragon\www`:

   ```bash
   cd C:\laragon\www
   git clone https://github.com/Whoisjonatan/rsu.git
   cd rsu
   ```

2. **Iniciar Laragon** (botón *Iniciar todo*) para que arranquen Apache y MySQL.

3. **Instalar dependencias:**

   ```bash
   composer install
   npm install
   ```

4. **Crear el archivo de configuración** y su clave:

   ```bash
   copy .env.example .env        # en Git Bash: cp .env.example .env
   php artisan key:generate
   ```

   El `.env.example` ya viene listo para Laragon: base de datos `rsu_reciclaje`, usuario `root`
   sin contraseña.

5. **Crear la base de datos y cargar los datos iniciales:**

   ```bash
   php artisan migrate --seed
   ```

   Si la base `rsu_reciclaje` no existe, Laravel pregunta si crearla: responder **yes**. Los
   seeders cargan el ubigeo, las funciones del personal, los turnos, las zonas, el catálogo de
   vehículos y el usuario administrador.

6. **Enlazar la carpeta de imágenes** (logos, fotos del personal y de vehículos):

   ```bash
   php artisan storage:link
   ```

7. **Compilar el front:**

   ```bash
   npm run build
   ```

8. **Abrir** `http://rsu.test`. Laragon crea ese dominio solo a partir del nombre de la carpeta;
   si no carga, *Menú › Apache › Recargar*.

### Día a día

- Con Laragon iniciado basta con abrir `http://rsu.test`.
- Al editar vistas, estilos o JavaScript: `npm run dev` recarga el navegador al vuelo (si no, hay
  que volver a ejecutar `npm run build`).
- Sin Laragon: `composer dev` levanta a la vez el servidor (`http://localhost:8000`), Vite y los
  logs.
- Tras un `git pull` con cambios en la base: `php artisan migrate`.

**Tareas automáticas (opcional).** Cada noche se marcan como gozadas las vacaciones que
terminaron y se cierran las programaciones vencidas (`routes/console.php`). En desarrollo se
pueden correr a mano con `php artisan vacations:close` y `php artisan schedulings:close`, o dejar
`php artisan schedule:work` abierto en una terminal.

## Opción B: con Docker

Solo hace falta [Docker Desktop](https://www.docker.com/products/docker-desktop/). La imagen
`whoisjonatan/rsu-app:1.0` ya trae PHP, Apache y el front compilado; la base de datos se crea y
se llena sola la primera vez.

1. **Crear los archivos de secretos** a partir de los ejemplos (no se suben a git):

   ```bash
   copy docker\app.env.example docker\app.env
   copy docker\db.env.example docker\db.env
   ```

2. **Llenarlos:**
   - `docker/app.env` → `APP_KEY` (generarla con `php artisan key:generate --show`) y
     `DB_PASSWORD`.
   - `docker/db.env` → `MYSQL_PASSWORD` (**la misma** que `DB_PASSWORD`) y
     `MYSQL_ROOT_PASSWORD`.

3. **Levantar:**

   ```bash
   docker compose up -d
   ```

   La primera vez tarda un poco: espera a MySQL, migra y carga los seeders
   (`docker compose logs -f app` para seguirlo).

| Servicio | Dirección |
|----------|-----------|
| Panel web | `http://localhost:8080` |
| phpMyAdmin | `http://localhost:8081` (usuario `root` o `rsu`, con las claves de `docker/db.env`) |
| MySQL (HeidiSQL, Workbench) | `127.0.0.1:3307` |

Detener: `docker compose down`. Borrar también la base de datos: `docker compose down -v`.

Ojo: MySQL toma las contraseñas de `docker/db.env` solo al crear el volumen. Si se cambian
después, hay que borrar el volumen (`docker compose down -v`) o cambiarlas dentro de MySQL.

## Acceso

**Administrador:** `admin@rsu.com` / `password` (también entra con el DNI `10000001`).

**Usuario con permisos limitados (opcional)**, para ver cómo cambia el menú según los permisos:

```bash
php artisan db:seed --class=TestUserSeeder    # prueba@rsu.com (DNI 10000002) / prueba123
```

**Terminal de marcación:** `/marcacion`. Pantalla pública, sin sesión iniciada, pensada para un
equipo compartido en el punto de fichaje. El trabajador se identifica con su DNI y su clave.

## Conectar la app móvil

La app Android llama a `http://10.0.2.2:8000/api/`, que desde el **emulador** apunta al
`localhost:8000` de la PC. Por eso, para probarla, el backend debe estar en el puerto 8000:

```bash
php artisan serve                      # emulador
php artisan serve --host=0.0.0.0       # celular físico en la misma red Wi-Fi
```

Con un celular físico hay que cambiar `BASE_URL` en `api/apiClient.java` por la IP de la PC
(por ejemplo `http://192.168.1.20:8000/api/`) y permitir el puerto 8000 en el firewall de Windows.

- **Conductores:** se crean en el panel (*Personal*) con la función *Conductor* y una contraseña;
  entran a la app con su DNI y esa contraseña.
- **Ciudadanos:** se registran desde la propia app y eligen su zona.

## Estado

Las pantallas del informe están implementadas en Blade. El panel principal se retiró el 4/10/2026 por decisión del equipo: repetía lo que ya muestra Inicio.

| Módulo | Pantallas |
|--------|-----------|
| Acceso | Inicio de sesión · Inicio |
| Vehículos | Catálogos · Listado · Ficha con imágenes |
| Personal | Funciones · Listado · Ficha · Contratos · Vacaciones · Usuarios y permisos |
| Asistencias | Terminal de marcación · Reporte (con exportación CSV) |
| Zonas | Zonas · Perímetro · Rutas (mapas con Leaflet) |
| Programación | Turnos · Listado · Ficha · Edición masiva · Calendario · Inicio de recorrido · Cambios y motivos · Feriados |
| Seguimiento | Recorridos en vivo · API de la app del conductor y del ciudadano · Calificaciones |

## Decisiones técnicas

| Capa | Herramienta | Motivo |
|------|-------------|--------|
| ORM | **Eloquent** | ORM oficial de Laravel |
| Vistas | **Blade** + componentes (`resources/views/components`) | Un solo proyecto; el servidor pinta las pantallas |
| Interactividad | **Alpine.js** | Modales, pestañas, mapas y la checklist en vivo, sin un framework de SPA |
| Estilos | **Tailwind CSS 4** | Tokens de la paleta en `@theme` (`resources/css/app.css`) |
| Iconos | **Lucide** (`mallardduck/blade-lucide-icons`) | Los mismos del diseño, como componentes `<x-lucide-…>` |
| Mapas | **Leaflet** + OpenStreetMap | Sin API key ni coste |
| Autenticación web | **Sesión por cookie** | Lo natural en Blade, con CSRF |
| Autenticación API | **Sanctum con tokens Bearer** | La app móvil Android |

### Un API, dos formas de entrar

- Las vistas Blade usan la **sesión**. Las pocas pantallas que trabajan en vivo (consulta de
  DNI, checklist de programación, programación masiva, inicio de recorrido, recorridos en vivo) llaman
  al mismo `/api` con esa cookie: `statefulApi()` en `bootstrap/app.php` hace que Sanctum la
  acepte.
- La **app móvil** entra con `POST /api/mobile/login` (DNI y clave) y manda
  `Authorization: Bearer …`.

Las reglas de negocio no se duplican: viven en los modelos, en los FormRequest y en
`app/Services`, y las usan tanto los controladores web (`app/Http/Controllers/Web`) como los
del API (`app/Http/Controllers/Api`).

## Configuración relevante

- `.env` — conexión MySQL (`rsu_reciclaje`), `APP_URL`, `APP_LOCALE=es`.
- `SANCTUM_STATEFUL_DOMAINS` — dominios cuyo JavaScript entra al API con la sesión
  (`rsu.test`, `localhost:8000`…). Si se sirve desde otro dominio, añadirlo aquí; si no, las
  pantallas en vivo devuelven 401 y mandan al login.
- `SESSION_DOMAIN=null` — así la cookie vale tanto en `rsu.test` como en `localhost`.

**Consulta de DNI (opcional).** Prellena nombres y apellidos al registrar personal. Viene
desactivada; para usarla hace falta un token del proveedor (consultasapi):

```
DNI_LOOKUP_DRIVER=consultasapi   # consultasapi | null (desactivado)
DNI_LOOKUP_TOKEN=
DNI_LOOKUP_API_KEY=
DNI_LOOKUP_TIMEOUT=8             # segundos antes de rendirse
```

Ojo: **solo devuelve apellidos y nombres** — ni correo, ni teléfono, ni licencia.

**Feriados del Perú.** "Cargar feriados Perú" los toma del calendario público de feriados de
Google (iCalendar), que se actualiza solo cada año; la respuesta se guarda 12 horas. Si no
responde, usa una lista interna con los feriados de ley. Se puede cambiar la fuente:

```
HOLIDAYS_FEED_URL=               # .ics de feriados; vacío = el de Google
HOLIDAYS_FEED_TIMEOUT=8          # segundos antes de usar la lista interna
```
