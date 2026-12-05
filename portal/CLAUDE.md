# Portal de entrenamiento de corredores · ficha del proyecto

**Qué es:** portal donde los corredores de firmas comisionistas entrenan el lanzamiento de ofertas en la rueda de negocios. El primer cliente es Mercado y Bolsa S.A. Cada corredor inicia sesión, calibra su pantalla, juega la simulación (réplica de la subasta o lanzamiento básico) y ve sus resultados y el ranking de su firma.
**Estado:** construido. Último trabajo: 30-nov-2026, en la réplica de la subasta según el segundo video.

## Técnica
- PHP 8 y MariaDB en Plesk. Código en `app/`, `database/`, `public/` y `storage/`. Guía completa en `LEEME.md`.
- Acceso: no hay registro abierto. El administrador crea las cuentas, registra los pagos (transferencia o Nequi) y activa las licencias, individuales o por paquete de la firma.
- Seguridad: bcrypt, bloqueo de 15 minutos tras 5 intentos fallidos, CSRF, cierre de sesión a las 8 horas, auditoría y token de un solo uso por partida.
- La réplica no usa el logo ni la dirección de la plataforma real, y se presenta como simulación.
- Paquete anterior: `portal.zip`, en la raíz del repositorio.

## Producto y diseño
- `PRODUCT.md`, en la raíz, es de este proyecto.
- Ver la sección «Design System: Revelco · Portal de entrenamiento» de `DESIGN.md` y `.impeccable/surfaces/portal.md`.
- Va de la mano con el calibrador (`calibrador/`).
