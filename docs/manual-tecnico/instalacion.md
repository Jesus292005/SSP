# Instalación local

Cómo levantar el sistema en una máquina nueva con Windows. Al terminar tendrás la aplicación en `https://localhost`, el correo local en Mailpit y las tres verificaciones de calidad funcionando. No hace falta instalar PHP ni Composer: todo corre dentro de Docker con Laravel Sail.

## Requisitos previos

| Herramienta | Dónde | Para qué |
|---|---|---|
| WSL2 con Ubuntu | Windows | El proyecto vive y se ejecuta dentro de WSL. |
| Docker Desktop, con la integración de WSL activada para Ubuntu | Windows | Corre los contenedores de Sail. |
| Git | WSL | Clonar el repositorio y hacer commits. |
| mkcert | **Windows** (no WSL) | Certificado HTTPS en el que confían los navegadores de Windows. |

Comprueba en WSL que Docker es el de Docker Desktop:

```bash
docker info --format '{{.OperatingSystem}}'   # debe decir: Docker Desktop
```

Clona el repositorio **dentro del sistema de archivos de WSL** (por ejemplo `~/proyectos/SSP`), no en `/mnt/c/...`: en `/mnt/c` todo corre mucho más lento.

## 1. Dependencias de Composer sin PHP local

La primera vez, `vendor/` no existe y por lo tanto tampoco `./vendor/bin/sail`. Se instala con un contenedor de un solo uso:

```bash
git clone https://github.com/Jesus292005/SSP.git ~/proyectos/SSP
cd ~/proyectos/SSP
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
  -v "$(pwd)":/var/www/html -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

Esa imagen trae PHP 8.4 (no existe una de 8.5); solo sirve para descargar `vendor/`. A partir de aquí todo se ejecuta con Sail, que usa PHP 8.5.

> Para no escribir `./vendor/bin/sail` cada vez puedes crear un alias en `~/.bashrc`: `alias sail='./vendor/bin/sail'`. En este manual se escribe completo.

## 2. HTTPS local con mkcert (en Windows)

El proyecto se sirve por HTTPS desde el primer día porque la cámara y el lector de QR del navegador solo funcionan así. El certificado se genera **en Windows**, porque Chrome y Edge de Windows confían en el almacén de certificados de Windows, no en el de WSL.

En PowerShell (Windows):

```powershell
winget install FiloSottile.mkcert     # si "winget" no responde, cierra y abre PowerShell
mkcert -install                       # instala el certificado raíz; acepta la ventana
ipconfig                              # anota la "Dirección IPv4" de tu Wi-Fi, p. ej. 192.168.1.50
cd $env:USERPROFILE
mkcert -cert-file cert.pem -key-file key.pem localhost 127.0.0.1 ::1 192.168.1.50
copy cert.pem, key.pem \\wsl$\Ubuntu\home\<tu-usuario>\proyectos\SSP\docker\certs\
```

Comprueba en WSL que los archivos llegaron y que git los ignora:

```bash
ls docker/certs/                                  # cert.pem  key.pem
git check-ignore docker/certs/cert.pem            # debe imprimir la ruta (está ignorado)
```

Los certificados **nunca** se suben al repositorio. Cada desarrollador genera los suyos. Si tu IP local cambia (otra red Wi-Fi), vuelve a generar el certificado con la IP nueva.

Cómo funciona: el servicio `https` de `compose.yaml` es un nginx (`nginx:alpine`) que recibe en el puerto 443, termina el TLS con esos certificados (`docker/nginx/https.conf`) y reenvía a la aplicación. Laravel confía en ese proxy por la variable `TRUSTED_PROXIES=*` del `.env` local, y por eso genera todas las URLs con `https://`. Fuera de local, `TRUSTED_PROXIES` queda vacía.

## 3. Levantar el sistema

```bash
./vendor/bin/sail up -d                 # la primera vez construye la imagen (varios minutos)
./vendor/bin/sail composer install      # vuelve a verificar las dependencias con PHP 8.5
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Abre `https://localhost` en Chrome de Windows: debe cargar sin advertencia de certificado.

Comprobaciones rápidas:

```bash
./vendor/bin/sail php -v                # PHP 8.5.x
./vendor/bin/sail ps                    # laravel.test, mysql, mailpit y https en "running"
```

Para trabajar en la interfaz con recarga automática, en lugar de `npm run build` deja corriendo `./vendor/bin/sail npm run dev`. Si existen los certificados de `docker/certs/`, Vite también sirve por HTTPS.

Para apagar todo: `./vendor/bin/sail down` (los datos de MySQL se conservan en un volumen de Docker).

La sesión vence a los 60 minutos de inactividad (constitución, "Sesiones"). El valor está fijo en `config/session.php` y no se lee del `.env`: `SESSION_LIFETIME` no tiene efecto. El `.env` sí lleva `SESSION_SECURE_COOKIE=true`. Con la cookie `Secure`, el navegador solo la envía por HTTPS o a `localhost`: para probar desde otro equipo o un celular usa `https://` (ver abajo).

### Zona horaria

Todas las fechas se guardan y se muestran en `America/Tijuana`. **El `.env` debe tener `APP_TIMEZONE=America/Tijuana`** (ya viene en `.env.example`; agrégala si tu `.env` es anterior a la 003). `config/app.php` usa el mismo valor por defecto, pero si el `.env` trae otra zona, manda la del `.env`. La sesión de MySQL se queda en UTC a propósito: así las columnas guardan exactamente la hora local que manda la aplicación.

- **Convención**: las migraciones no usan valores por defecto de la base para fechas (`useCurrent()`, `CURRENT_TIMESTAMP`); las acciones guardan `now()`. `tests/Feature/Entorno/ZonaHorariaTest.php` lo comprueba.
- **Datos locales anteriores a la 003**: se guardaron en UTC. No se migran: regenera la base con `./vendor/bin/sail artisan migrate:fresh` (o `demo:preparar`).

### "Continuar con Google" (opcional)

Sin las credenciales, el botón no aparece y todo lo demás funciona. Para probarlo:

1. Entra a [Google Cloud](https://console.cloud.google.com/) y elige el proyecto del equipo, o crea uno.
2. En **Google Auth Platform**, llena el nombre de la aplicación y los correos de contacto, con público **Externo**. Solo se usan los permisos básicos (`openid`, `email` y `profile`), así que no hacen falta usuarios de prueba.
3. En **Clientes**, crea uno de tipo **Aplicación web** con la URI de redireccionamiento autorizada `https://localhost/google/regreso`.
4. Copia el ID y el secreto a tu `.env`, en `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET`. **Nunca los subas al repositorio ni los compartas por chat.**
5. Revisa que `APP_URL` sea `https://localhost`: con ella se arma la dirección de regreso.

Google no acepta una IP como dirección de regreso: "Continuar con Google" solo se prueba en la computadora, no desde un celular en la red local. En producción se agrega la dirección del dominio (`https://<dominio>/google/regreso`) al cliente y las dos variables al servidor.

## 4. Correo local con Mailpit

En local, ningún correo sale a internet: todos llegan a Mailpit. El `.env` ya trae `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` y `MAIL_PORT=1025`. Los correos de eventos salen en segundo plano; no hay que levantar nada más (ver [correos en segundo plano](correos-en-segundo-plano.md)).

- Bandeja: `http://localhost:8025`.
- Prueba: `./vendor/bin/sail artisan tinker` y después `Mail::raw('prueba', fn ($m) => $m->to('a@example.com'));`. El correo aparece en la bandeja.

## 5. Puertos ocupados

Si Windows ya usa alguno de estos puertos, cámbialo en tu `.env` (las líneas están comentadas en `.env.example`) y vuelve a ejecutar `./vendor/bin/sail up -d`:

| Variable | Valor por defecto | Servicio |
|---|---|---|
| `APP_PORT` | 80 | Aplicación por HTTP (sin proxy) |
| `HTTPS_PORT` | 443 | Proxy HTTPS. Si lo cambias, entra con `https://localhost:<puerto>`. |
| `FORWARD_DB_PORT` | 3306 | MySQL, para conectarte con un cliente gráfico (usuario `sail`, contraseña `password`) |
| `FORWARD_MAILPIT_DASHBOARD_PORT` | 8025 | Bandeja de Mailpit |
| `VITE_PORT` | 5173 | Servidor de desarrollo de Vite |

## 6. Pruebas, formato y análisis estático

Ver `docs/manual-tecnico/calidad.md`. En resumen, antes de cada commit:

```bash
./vendor/bin/sail pest
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

Las pruebas usan la base de datos MySQL `testing`, que Sail crea automáticamente la primera vez que levanta MySQL. Si no existe (por ejemplo, porque el volumen de MySQL se creó antes), bórralo y vuelve a levantar: `./vendor/bin/sail down -v && ./vendor/bin/sail up -d` (esto borra los datos locales).

## 7. Laravel Boost con Claude Code

Boost da a Claude Code acceso a la documentación de las versiones instaladas y a herramientas sobre la aplicación. Ya está instalado y registrado en el repositorio:

- `.mcp.json` registra el servidor `laravel-boost` con el comando `./vendor/bin/sail artisan boost:mcp`. Se ejecuta a través de Sail porque la máquina no tiene PHP; por eso **Sail debe estar levantado** para que el servidor responda.
- `boost.json` guarda las opciones de instalación (Claude Code, guías, servidor MCP y Sail).
- Boost escribe sus guías dentro del bloque `<laravel-boost-guidelines>` de `CLAUDE.md`. El resto de `CLAUDE.md` es del equipo y Boost no lo toca.

Para comprobarlo, abre Claude Code en la carpeta del proyecto y escribe `/mcp`: debe aparecer `laravel-boost` como conectado. La primera vez, Claude Code pregunta si apruebas el servidor del proyecto.

Para actualizar las guías después de cambiar de versión de un paquete: `./vendor/bin/sail artisan boost:update`. Revisa con `git diff CLAUDE.md` que solo cambió el bloque de Boost.

## 8. Cuenta de la administradora

Se ejecuta **una vez por instalación** (también en producción). Crea la única cuenta de administradora, con el correo verificado y sin contraseña, y le envía el correo "Crea una nueva contraseña" (vence en 60 minutos):

```bash
./vendor/bin/sail artisan administradora:crear
# o sin preguntas:
./vendor/bin/sail artisan administradora:crear --nombre="…" --apellido-paterno="…" [--apellido-materno="…"] --correo="…" --no-interaction
```

| Caso | Resultado |
|---|---|
| Datos válidos y sin administradora | Crea la cuenta, envía el correo y termina con código 0. |
| Ya existe una administradora | "Ya existe una cuenta de administradora. El sistema solo admite una." Código 1, sin cambios. |
| Datos no válidos o correo repetido | Lista de errores en español. Código 1, sin cambios. |
| La cuenta se creó, pero el correo no salió | Advertencia y código 0. La encargada puede usar "¿Olvidaste tu contraseña?" con su correo. |

El correo solo aparece en la consola de quien instala; nunca en el log. No forma parte de `demo:preparar`.

## Problemas comunes

| Síntoma | Causa probable | Solución |
|---|---|---|
| `https://localhost` muestra "La conexión no es privada" | Falta `mkcert -install` en Windows, o el certificado no incluye `localhost` | Repite el paso 2. |
| El servicio `https` no arranca (`sail ps` no lo muestra) | Faltan `docker/certs/cert.pem` o `key.pem` | Repite el paso 2 y ejecuta `./vendor/bin/sail up -d`. |
| La página carga sin estilos por HTTPS | Faltan los assets compilados | `./vendor/bin/sail npm run build`. |
| `Connection refused` al migrar | MySQL todavía está arrancando | Espera unos segundos y repite. |
| `/mcp` muestra `laravel-boost` desconectado | Sail está apagado | `./vendor/bin/sail up -d` y reinicia Claude Code. |

## Probar desde un celular

Los celulares (Android o iPhone) se usan para probar la cámara y la lectura de los códigos QR, y esas funciones del navegador solo existen con HTTPS. Para entrar desde un celular se necesitan tres cosas: que esté en la misma red Wi-Fi que la computadora, que confíe en el certificado local y que la red deje pasar la conexión hasta los servicios.

### Por qué hace falta un paso extra con WSL2

Un celular no llega directamente a un servicio que corre **dentro** de WSL2: WSL2 tiene su propia red virtual (NAT) y la red local no la ve. Hay dos salidas: el modo de red *mirrored* de WSL o redirigir el puerto desde Windows.

En este proyecto, Sail corre en **Docker Desktop**, y Docker Desktop publica los puertos de los contenedores en Windows, no dentro de WSL. Por eso la opción recomendada solo necesita abrir el puerto en el firewall de Windows. Para confirmar que tu máquina usa Docker Desktop, ejecuta en WSL:

```bash
docker info --format '{{.OperatingSystem}}'   # debe decir: Docker Desktop
```

### Opción recomendada: permitir el puerto 443 en el firewall de Windows

1. Averigua la IP local de Windows. En PowerShell: `ipconfig`. Busca la "Dirección IPv4" del adaptador Wi-Fi (por ejemplo, `192.168.1.50`).
2. Genera el certificado de mkcert incluyendo esa IP (en Windows, ver "HTTPS local"): `mkcert localhost 127.0.0.1 192.168.1.50`.
3. Abre PowerShell **como administrador** y permite el puerto 443 solo en redes privadas:
   ```powershell
   New-NetFirewallRule -DisplayName "SSP HTTPS (red local)" -Direction Inbound -Protocol TCP -LocalPort 443 -Action Allow -Profile Private
   ```
4. Comprueba que la red Wi-Fi esté marcada como **Privada** en Windows (Configuración → Red e Internet → Wi-Fi → propiedades de la red).
5. Instala en el celular el certificado raíz de mkcert (`rootCA.pem`; su carpeta se ve con `mkcert -CAROOT` en Windows):
   - **Android**: copia el archivo al teléfono → Ajustes → Seguridad → Cifrado y credenciales → Instalar un certificado → Certificado de CA.
   - **iPhone**: envía el archivo al teléfono y ábrelo → Ajustes → General → VPN y gestión de dispositivos → instala el perfil. Después: Ajustes → General → Información → Ajustes de confianza de certificados → activa el certificado de mkcert.
6. Compila los assets (los celulares no usan el servidor de Vite): `./vendor/bin/sail npm run build`.
7. Desde el celular, abre `https://192.168.1.50/demo/entrar-como`.

Para quitar la regla cuando ya no se use:

```powershell
Remove-NetFirewallRule -DisplayName "SSP HTTPS (red local)"
```

### Si no conecta: modo de red *mirrored* de WSL

Úsalo si Docker corre como motor nativo dentro de WSL (no con Docker Desktop) o si la opción recomendada no funcionó. Requiere Windows 11 versión 22H2 o posterior.

1. Crea o edita `%UserProfile%\.wslconfig` en Windows:
   ```ini
   [wsl2]
   networkingMode=mirrored
   ```
2. Reinicia WSL desde PowerShell: `wsl --shutdown`, y vuelve a abrir la terminal de WSL.
3. Permite el puerto en el firewall de Hyper-V, que filtra el tráfico hacia WSL (PowerShell como administrador):
   ```powershell
   New-NetFirewallHyperVRule -Name "SSP-HTTPS" -DisplayName "SSP HTTPS (WSL)" -Direction Inbound -VMCreatorId '{40E0AC32-46A5-438A-A0B2-2B479E8F2E90}' -Protocol TCP -LocalPorts 443
   ```
4. Mantén también la regla del firewall de Windows de la opción recomendada.
5. Levanta Sail de nuevo (`./vendor/bin/sail up -d`) y prueba desde el celular con la misma dirección.

### Último recurso: redirigir el puerto desde Windows

No se recomienda, porque la IP de WSL cambia en cada reinicio y hay que repetir el paso.

```powershell
# En WSL: hostname -I   → toma la primera IP (p. ej. 172.20.10.5)
netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=443 connectaddress=172.20.10.5 connectport=443
# Para quitarlo:
netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=443
```

### Resultado de la prueba en celulares reales

| Fecha | Máquina | Opción | Celular | Resultado |
|---|---|---|---|---|
| 2026-12-17 | Windows 11 con WSL2 (Ubuntu) y Docker Desktop | Recomendada: certificado de mkcert con la IP de Wi-Fi y regla del firewall de Windows en red privada | iPhone | Funciona: acceso, crear cuenta, verificar correo, recuperar contraseña y "Mi cuenta" de la 002 por `https://<IP>`. |
| 2026-12-29 | La misma | Recomendada, aceptando la advertencia del certificado en Chrome (sin instalar el certificado raíz en el celular) | Android | Funciona: Staff, invitar y activar, confirmaciones y campos de fecha y hora de la 003. |
| — | — | — | iPhone | Pendiente para la 003: Safari y los campos de fecha y hora. |

Nota: si `mkcert` no se reconoce justo después de `winget install`, cierra y vuelve a abrir PowerShell. Sin el certificado en `docker/certs/`, el servicio `https` no arranca: mientras tanto usa `APP_URL=http://localhost` en tu `.env`, o los enlaces de los correos no abrirán.
