# Charlie & Co. · tienda en línea

Sitio: https://charlieandco.revelco.com.co · Administración: https://charlieandco.revelco.com.co/admin/

## Subir una actualización a Plesk
1. Plesk → Archivos → carpeta del dominio `charlieandco.revelco.com.co`.
2. Sube el zip de `entregas/` y descomprímelo **ahí mismo** (el zip trae `index.html` en su raíz). Acepta reemplazar.
3. No subas nunca `conexion.php` ni `enviar-correo-smtp.php`: ya están en el servidor.

## Archivos viejos que conviene borrar del servidor
`leame_administración_de_productos.txt` (tenía la clave vieja), `info.php`, `phpinfo.php`, `prueba-db.php`, `test-correo.php`, `test-upload.php`, `index.html.bak`. El `web.config` ya los bloquea, pero es mejor no tenerlos.

## Administración
- Primer ingreso: usuario `charlie` y la clave temporal que viene en `config-admin.php` del zip; el sistema pide una clave nueva.
- **Productos**: lista por categoría. «+ Producto de precio fijo» o «+ Piezas por peso».
- **Piezas por peso**: nombre, precio por gramo y los pesos (uno por línea). Cada peso es un paquete único.
- **Temporada y ajustes**: fecha final de Navidad, nombres de categoría y redondeo de precios. Al final, **Aviso de pedidos nuevos**: conecta tu bot de Telegram (los pasos están ahí mismo) y toca «Conectar y enviar prueba». También está la opción de WhatsApp con CallMeBot, para cuando tengan cupo.
- **Pedidos**: cada pedido tiene un número (CH-0042) y un estado. Cambia el estado (y si quieres escribe una nota, por ejemplo la hora de llegada o el valor del envío) y toca **Guardar estado**. Luego toca **Avisar por WhatsApp**: se abre el chat del cliente con el mensaje listo; solo le das enviar. Arriba hay filtros: Pendientes, Entregados, Cancelados y Todos.
- **Consulta tu pedido** (https://charlieandco.revelco.com.co/pedido/): el cliente escribe su número de pedido y su WhatsApp y ve en qué va.
