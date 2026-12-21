# Radar Amazon

Radar de oportunidades de productos virales en Amazon para creadores de contenido (amazon.revelco.com.co). En español e inglés, abierto a más idiomas. Desarrollado por Revelco Digital.

- **Qué hace:** importas productos de Amazon (enlaces, filas de una hoja, CSV o a mano), cada dato queda con su fuente y su fecha; los revisas, guardas y comparas; preparas publicaciones con texto, imágenes, video, canal y fecha; y tienes una página pública de recomendaciones. Los enlaces de afiliado se activan cuando tienes tu identificador.
- **Qué no hace:** no descarga datos de Amazon por su cuenta (no hay una fuente gratuita y permitida, ver `docs/FUENTES.md`), no inventa ventas ni precios y no publica en redes por ti.

## Documentos
- `docs/PLESK.md`: instalación, despliegue, verificación y reversión en Plesk.
- `docs/USO.md`: cómo encontrar, revisar, guardar y preparar recomendaciones.
- `docs/MANUAL-AFILIADO.md`: manual sencillo para el creador afiliado (radar, guardados, Instagram y TikTok).
- `docs/IDIOMAS.md`: español e inglés; cómo agregar portugués u otro idioma.
- `docs/FUENTES.md`: fuentes investigadas, costos, condiciones, campos y límites; requisitos de afiliación.
- `docs/PRUEBAS.md`: funciones verificadas y cómo probarlas.
- `docs/plantilla-radar-amazon.csv`: plantilla de importación (también se descarga desde la app).
- `PROMPT.md`: el encargo original.

## Estructura
```
app/          lógica (lib/), rutas (routes.php) y vistas (views/) — fuera de la web
config/       config.example.php (copiar como config.php, que no va a Git)
database/     migraciones MySQL y SQLite
public/       raíz web: index.php, assets/, web.config
storage/      subidas, registros y base local (fuera de la web, no va a Git)
herramientas/ migrar.php, armar-zip.py
tests/        unit.php, e2e.cjs
```
