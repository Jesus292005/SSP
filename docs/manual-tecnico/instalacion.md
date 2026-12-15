# Instalación local

> Documento en construcción dentro de la funcionalidad 001. Por ahora solo contiene la sección para probar desde un celular; los pasos completos de instalación se agregan al implementar la 001.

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

Pendiente: se anota aquí qué opción funcionó en las máquinas del equipo al ejecutar el escenario 9 de `specs/001-base-del-proyecto/quickstart.md`.
