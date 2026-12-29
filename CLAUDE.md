# Proyectos de Revelco · reglas para Claude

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
| Calibrador de pantalla | `calibrador/` | `calibrador/CLAUDE.md` |
| Xperia Z4 a Android 12 | `XPERIA_Z4_ANDROID12/` | `XPERIA_Z4_ANDROID12/CLAUDE.md` |

Proyectos publicados que **no** están en este repositorio: Akkos Arquitectura (akkos.revelco.com.co), Charlie & Co. (charlieandco.revelco.com.co) y Radar BMC–SECOP (radar.revelco.com.co).

Proyectos en **su propio repositorio**:
- **Trattoria del Barrio y Cafetería · Toteat** (trattoria.revelco.com.co): diagnóstico financiero con Toteat y sitio con administración. Repositorio privado `negrorevelo-crypto/cafeteria-toteat`. Si el usuario habla de la trattoria, la cafetería, Imevi o Toteat, agrégalo a la sesión con `add_repo` y lee su `CLAUDE.md` y `docs/HISTORIA.md` (bitácora con estado y pendientes).

## Ramas y GitHub

- `main` es lo publicado de todos los proyectos. **Cada proyecto tiene su propia rama, con el nombre de su carpeta** (`amazon-radar`, `charlieandco`, `bodylaser`…), creada desde `main`. Nunca se trabajan dos proyectos en la misma rama.
- Al empezar: si la rama que asigna el entorno no es la del proyecto, cambiarse a la del proyecto (traerla de `origin` o crearla desde `main`) y avisarle al usuario.
- En la rama de un proyecto solo se cambia su carpeta y, en los archivos compartidos (`CLAUDE.md`, `DESIGN.md`, `.gitignore`, `.impeccable/`), solo la parte de ese proyecto.
- La rama se une a `main` **cuando el usuario lo pida**, después de publicar y comprobar el sitio. Así `main` siempre es lo que está en Plesk.
- Un proyecto grande o con datos privados va mejor en su propio repositorio, como la Trattoria.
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
