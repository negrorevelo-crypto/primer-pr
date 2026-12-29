RADAR BMC/SECOP - API v1

Estructura:
api/
  common.php
  bmc.php
  suppliers.php
  web.config

OBJETIVO
- bmc.php: consulta oportunidades BMC por estado.
- suppliers.php: toma una necesidad/producto y busca en el histórico SECOP II procesos con proveedor adjudicado, agrupando las empresas y mostrando contratos relacionados.

INSTALACIÓN
1. En la carpeta pública del subdominio radar.revelco.com.co cree:
   api\
2. Suba los cuatro archivos de esta carpeta dentro de:
   radar.revelco.com.co\api\
3. NO suba config.php a esta carpeta.
4. En el config.php privado que ya usa el robot SECOP, agregue antes del cierre final del array:

   'radar' => [
     'api_key' => 'CAMBIE_ESTA_CLAVE'
   ],

   Use una clave propia larga, sin espacios.

5. IMPORTANTE: common.php espera encontrar el config.php privado en:
   <home>\radar-robots\config.php

   Si en Plesk la carpeta radar-robots está en otra ubicación, se debe ajustar la línea $configPath de common.php.

PRUEBAS
- BMC:
  https://radar.revelco.com.co/api/bmc.php?k=SU_CLAVE
- BMC por estado:
  https://radar.revelco.com.co/api/bmc.php?k=SU_CLAVE&state=Manifestación%20de%20interés
- Histórico SECOP:
  https://radar.revelco.com.co/api/suppliers.php?k=SU_CLAVE&need=alimentos%20para%20refrigerios

NOTA SOBRE LOS ESTADOS BMC
El endpoint permite filtrar cualquier estado que ya exista en bmc_proceso.
Actualmente el robot instalado está capturando Manifestación de interés. Para que el selector
del Radar pueda mostrar otros estados (Rueda de selección, Negociación, etc.), primero hay que
capturar la petición "todos.txt" del portal Transparencia y ejecutar el robot con ella.

NOTA SOBRE SECOP
La búsqueda histórica usa el conjunto oficial "SECOP II - Procesos de Contratación" (p6dx-8zbt)
y utiliza los campos de proveedor adjudicado, NIT, proceso, entidad, fecha, valor y URL.
Es una consulta en línea: no descarga millones de registros a la base local.

SEGURIDAD
- config.php permanece fuera de la raíz pública.
- La clave de API se envía como k=... o por el header X-Radar-Key.
- No publique la clave en documentos, repositorios ni capturas.
