# Proyectos de Revelco

Cada proyecto está en su propia carpeta, con una **ficha** (`CLAUDE.md`) que resume qué es, cómo se publica y qué queda pendiente.

| Proyecto | Carpeta | En línea |
|---|---|---|
| Revelco Digital | [`revelco/`](revelco/CLAUDE.md) | https://digital.revelco.com.co |
| Revelco S.A.S. | [`revelco-sas/`](revelco-sas/CLAUDE.md) | https://revelco.com.co |
| Tinto o Miedo | [`tinto-o-miedo/`](tinto-o-miedo/CLAUDE.md) | https://tinto-o-miedo.revelco.com.co |
| Chelart Construction | [`chelart/`](chelart/CLAUDE.md) | https://chelartconstruction.revelco.com.co |
| ATuRitmo (antes SumaRitmo) | [`aturitmo/`](aturitmo/CLAUDE.md) | https://aturitmo.revelco.com.co |
| Portal de entrenamiento | [`portal/`](portal/CLAUDE.md) | — |
| Calibrador de pantalla | [`calibrador/`](calibrador/CLAUDE.md) | — |
| Xperia Z4 a Android 12 | [`XPERIA_Z4_ANDROID12/`](XPERIA_Z4_ANDROID12/CLAUDE.md) | — |

Fuera de este repositorio: Akkos Arquitectura (https://akkos.revelco.com.co), Charlie & Co. (https://charlieandco.revelco.com.co) y Radar BMC–SECOP (https://radar.revelco.com.co).

## Cómo trabajar con Claude Code

**Una sesión nueva por proyecto.** Al abrirla, pega el mensaje del proyecto:

- `Trabajemos en Revelco Digital (carpeta revelco).`
- `Trabajemos en Revelco S.A.S. (carpeta revelco-sas).`
- `Trabajemos en Tinto o Miedo (carpeta tinto-o-miedo).`
- `Trabajemos en Chelart (carpeta chelart).`
- `Trabajemos en ATuRitmo (carpeta aturitmo).`
- `Trabajemos en el portal de entrenamiento (carpeta portal).`

Claude lee solo la ficha de ese proyecto y continúa desde ahí. Al terminar, pídele: **«sube los cambios y pásalos a main»**. Así la próxima sesión arranca con todo al día.

**En el computador**, después de cada sesión ejecuta `git checkout main` y `git pull` para tener lo último.

**Para publicar**, pide «dame el zip para Plesk». Se descomprime en la carpeta del dominio, la misma que contiene `public`.
