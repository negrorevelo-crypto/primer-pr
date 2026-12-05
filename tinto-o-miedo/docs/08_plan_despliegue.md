# 08. Plan de despliegue

## Condición previa
No desplegar ni exponer públicamente el servicio sin autorización expresa y validación de seguridad básica.

## Lista de comprobación
1. Confirmar entorno de desarrollo separado de producción.
2. En el subdominio autorizado, confirmar versión efectiva de PHP, extensiones, MariaDB, límites y permisos reportados por el proveedor.
3. Crear directorio, base de datos y usuario independientes.
4. Configurar secretos fuera de la raíz pública.
5. Configurar HTTPS y comprobar renovación del certificado.
6. Aplicar migraciones revisadas y no destructivas.
7. Configurar correo transaccional aprobado.
8. Configurar almacenamiento privado de imágenes.
9. Configurar logs sanitizados, límites de tasa y tareas programadas.
10. Ejecutar suite de pruebas y revisión de seguridad.
11. Probar copia de seguridad y restauración.
12. Preparar procedimiento de reversión.
13. Obtener aprobación expresa antes de cambios DNS, producción o exposición pública.

## Paquete v0.3
- `sh tinto-o-miedo/bin/package.sh` genera `entregas/tinto-o-miedo-plesk.zip` sin `config/config.php`, `.env`, logs ni datos de demostración. `entregas/` está excluido del repositorio.
- Los pasos de subida están en `tinto-o-miedo/README.md`. El punto 7 (correo) sigue bloqueado: con `mail_driver = disabled` no se puede completar un registro. El punto 8 no aplica todavía (fotos aplazadas, D-047).
- **Despliegue autorizado por el propietario (D-055).** La subida es manual desde Plesk. Desde la sesión de desarrollo no hay acceso al servidor y `tinto-o-miedo.revelco.com.co` todavía no resolvía por DNS desde fuera.
- Ningún paso de esta lista se ha ejecutado en el servidor desde la sesión de desarrollo.

## Estado actual
El propietario informa que `tinto-o-miedo.revelco.com.co` fue creado en Plesk. La captura muestra un certificado Let’s Encrypt asignado y la redirección HTTP→HTTPS activa, pero Plesk advierte que el dominio no resuelve por DNS; `www.tinto-o-miedo.revelco.com.co` no está asegurado. No hay evidencia de acceso remoto desde esta sesión ni se han realizado cambios en DNS, hosting o producción.
