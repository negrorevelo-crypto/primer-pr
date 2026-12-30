# Proyectos de Revelco · reglas para Claude

> **Esta rama (`readme-como-empezar`) ya no se usa desde el 29-dic-2026.** Cada proyecto tiene su propia rama, con el nombre de su carpeta, creada desde `main`: `amazon-radar`, `aturitmo`, `bodylaser`, `charlieandco`, `chelart`, `coralina`, `microseries`, `plano-casa-bogota`, `radar-bmc-secop`, `revelco`, `revelco-sas`, `tinto-o-miedo`. Las reglas generales y las herramientas de Claude están en `indice-proyectos`. Al empezar, cámbiate a la rama del proyecto (`git fetch origin <proyecto> && git checkout <proyecto>`) y trabaja solo ahí; si el proyecto no tiene rama, créala desde `main`. No guardes nada nuevo en esta rama.

Este repositorio reúne varios proyectos independientes, cada uno en su carpeta. **Cada sesión trabaja en un solo proyecto.**

## Al empezar una sesión

1. El usuario dirá en qué proyecto trabajar. Si no lo dice, pregúntale cuál antes de leer nada más.
2. Lee **solo** la ficha `CLAUDE.md` de esa carpeta y su README. No recorras los demás proyectos.
3. Trabaja y guarda solo dentro de esa carpeta, salvo que el usuario pida otra cosa.

| Proyecto | Carpeta | Ficha |
|---|---|---|
| Revelco Digital (digital.revelco.com.co) | `revelco/` | `revelco/CLAUDE.md` |
| Revelco S.A.S. (revelco.com.co) | `revelco-sas/` | `revelco-sas/CLAUDE.md` |
| Tinto o Miedo (tinto-o-miedo.revelco.com.co) | `tinto-o-miedo/` | `tinto-o-miedo/CLAUDE.md` |
| Chelart Construction | `chelart/` (+ `dev/`, `docker-compose.yml`) | `chelart/CLAUDE.md` |
| ATuRitmo (antes SumaRitmo) | `aturitmo/` | `aturitmo/CLAUDE.md` |
| Portal de entrenamiento de corredores | `portal/` | `portal/CLAUDE.md` |
| Charlie & Co. (charlieandco.revelco.com.co) | `charlieandco/` | `charlieandco/CLAUDE.md` |
| Calibrador de pantalla | `calibrador/` | `calibrador/CLAUDE.md` |
| Xperia Z4 a Android 12 | `XPERIA_Z4_ANDROID12/` | `XPERIA_Z4_ANDROID12/CLAUDE.md` |
| Radar BMC–SECOP (radar.revelco.com.co) | `radar-bmc-secop/` | `radar-bmc-secop/CLAUDE.md` |
| La Coralina – El Desquite (POT Villavicencio) | `coralina/` | `coralina/CLAUDE.md` |
| BodyLaser · Dra. Sandra Buitrago (bodylaser.revelco.com.co) | `bodylaser/` | `bodylaser/CLAUDE.md` |
| Plano Casa Bogotá (recorrido 3D del plano) | `plano-casa-bogota/` | `plano-casa-bogota/CLAUDE.md` |
| Radar Amazon · productos virales (amazon.revelco.com.co, por publicar) | `amazon-radar/` | `amazon-radar/CLAUDE.md` |

### Ideas de negocio (en estudio, sin sitio publicado)

| Idea | Carpeta | Ficha |
|---|---|---|
| Microseries digitales desde Colombia (productora y distribuidora) | `microseries/` | `microseries/CLAUDE.md` |

Proyectos publicados que **no** están en este repositorio: Akkos Arquitectura (akkos.revelco.com.co). Radar BMC–SECOP tiene carpeta desde el 10-dic-2026 (código de la página traído de Plesk; falta `radar-robots`).

## Ramas y GitHub

- La rama principal es `main` y tiene todo. Cada sesión trabaja en la rama que le asigne el entorno y, al terminar, se une a `main` **si el usuario lo pide**.
- Nunca subas secretos: `config/*-secrets.php`, `config/config.php`, `.env`. Ya están en `.gitignore`.

## Cómo trabaja el usuario

- Escribe en español (Colombia) y suele trabajar desde el celular. Explica en lenguaje sencillo y paso a paso, sin jerga.
- Publica él mismo en **Plesk sobre Windows/IIS** (servidor `wp20.securedwebserver.net`). Cada sitio tiene su **Document root** en la carpeta `public` de su proyecto.
- **Zips de actualización:** arma el zip con las rutas tal como se ven desde la **carpeta del dominio** (por ejemplo `public/index.html`, no `index.html`), para que se descomprima en la raíz del dominio. Así se evita el error del 5-dic-2026, cuando un zip quedó fuera de `public`. Los zips van en `entregas/`, que no se sube a Git.
- Antes de entregar un cambio visual, muéstrale capturas de computador y celular.

## Recursos compartidos

- `DESIGN.md`: sistemas de diseño de varios proyectos; usa solo la sección del proyecto en curso. `PRODUCT.md` es del portal.
- `.impeccable/surfaces/<proyecto>.md`: dirección de diseño de cada sitio.
- `.claude/skills/`: skills de diseño (`impeccable`), animación e Instagram (`ig-*`) y `watch` (ver videos: saca cuadros y transcripción; de bradautomates/claude-video, instalada el 9-dic-2026). `watch` necesita `yt-dlp` (`pip install yt-dlp`) y, para enlaces de YouTube u otras páginas, que la red del entorno permita esos dominios. La transcripción de voz es local (WhisperX, `setup.py --backend whisperx`, con `WATCH_WHISPERX_VAD=pyannote` porque la web de GitHub está bloqueada); la red ya permite PyTorch y Hugging Face. Al arrancar la sesión solo se instala `yt-dlp`; la transcripción se instala la primera vez que se usa la skill (unos 5 minutos). Nuestra copia de `watch` tiene dos arreglos marcados «Revelco 9-dic-2026» en `setup.py` y `local_whisperx.py`.
- La red del entorno permite estos dominios: `www.revelco.com.co`, `chelartconstruction.revelco.com.co`, `tinto-o-miedo.revelco.com.co`, `akkos.revelco.com.co`, `radar.revelco.com.co` y `download.geonames.org`. `digital.revelco.com.co` no está en la lista.

## Para proyectos nuevos

Patrones de agentes (guía de Anthropic, 8 fichas, 9-dic-2026). **No aplica a los proyectos que ya existen**, que funcionan bien; úsalo solo al arrancar uno nuevo.

- **Empezar simple:** un solo agente con pocas herramientas. Agrega piezas solo cuando un prompt ya no alcance.
- **Desde el primer día, dos hooks:** uno que bloquee secretos antes de subir (`config.php`, `*-secrets.php`, `.env`) y otro que revise que el zip lleve todo bajo `public/`.
- **Entrega en un orden fijo:** armar el zip → revisar rutas → capturas de computador y celular → guardar en `entregas/`. Si un paso falla, se detiene.
- **Si el sitio recibe mensajes** (formularios, preguntas): un modelo barato (Haiku) los clasifica y cada tipo va a su propia respuesta.
- **Textos importantes:** escribir, calificar de 1 a 5 con criterios claros y corregir; parar al llegar a 5 o a las 3 rondas.
- **Revisiones grandes:** seguridad, celular y enlaces en paralelo, con un solo informe al final.
- **Lista fija de pruebas por sitio:** correrla antes y después de cada cambio; el zip sale solo si todo pasa.
