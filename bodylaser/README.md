# BodyLaser · bodylaser.revelco.com.co

Sitio de una página del centro de estética BodyLaser (Dra. Sandra Buitrago).

## Ver en local
```bash
cd bodylaser/public && python3 -m http.server 8471
```
y abrir http://127.0.0.1:8471

## Publicar en Plesk
1. En Plesk, crear el subdominio `bodylaser.revelco.com.co` con **Document root** `bodylaser.revelco.com.co/public` y activar SSL (Let's Encrypt).
2. Subir el zip de `entregas/` en la **carpeta del dominio** y descomprimir: todo queda dentro de `public/`.
3. Abrir el sitio y revisar en celular.

## Cambiar datos
- WhatsApp: `public/app.js`, constante `WHATSAPP`.
- Dirección y horario: `public/index.html`, busca `data-dato`.
- Fotos: reemplazar en `public/img/` las que empiezan por `ref-` (o volver a correr `dev/preparar-imagenes.py`).
