/* Revelco i18n: English lives in the HTML; Spanish lives here. Runs in <head> so the page never flashes the wrong language. */
(function () {
  var root = document.documentElement;
  root.classList.add('js');

  window.REVELCO_ES = {
    'skip': 'Saltar al contenido',
    'nav.services': 'Servicios',
    'nav.work': 'Proyectos',
    'nav.process': 'Proceso',
    'nav.cta': 'Iniciar proyecto',

    'hero.title': 'Webs y apps: primero el plano, luego la obra.',
    'hero.lede': 'Revelco diseña y construye páginas web y aplicaciones para empresas en Estados Unidos y Latinoamérica. En inglés y en español, desde el primer boceto hasta el día del lanzamiento.',
    'hero.cta': 'Iniciar su proyecto',
    'hero.work': 'Ver proyectos',
    'hero.n1': 'Bilingüe EN / ES',
    'hero.n2': 'Horario de EE. UU.',
    'hero.n3': 'Diseño y código en un solo equipo',
    'hero.tag': 'Detalle · construido y en línea',
    'hero.figure': 'Una página web y una aplicación móvil dibujadas en plano y luego llenas con un proyecto real',

    'tb.studio': 'Estudio',
    'tb.project': 'Proyecto',
    'tb.projectv': 'Su página o aplicación',
    'tb.sheet': 'Plano',
    'tb.scale': 'Escala',
    'tb.rev': 'Rev',
    'tb.lang': 'Idioma',

    'svc.title': 'Lo que construimos',
    'svc.lede': 'Un solo estudio para todo el trabajo: lo planeamos, lo diseñamos, escribimos el código, lo publicamos en su dominio y lo mantenemos funcionando.',
    'svc.table': 'Cuadro de servicios',
    'svc.c1': 'Marca',
    'svc.c2': 'Elemento',
    'svc.c3': 'Qué recibe',
    'svc.c4': 'Hecho en',
    'svc.w1': 'Páginas web para empresas',
    'svc.w1d': 'Sitios rápidos y bilingües que explican lo que usted hace y convierten visitas en llamadas: servicios, portafolio, reseñas y un formulario de cotización que llega a su correo.',
    'svc.w1e': 'Chelart Construction',
    'svc.w2': 'Aplicaciones web',
    'svc.w2d': 'Software hecho a la medida de su negocio: cuentas de usuario, roles, licencias, registro de pagos, paneles privados e informes.',
    'svc.w2e': 'Portal de corredores',
    'svc.a1': 'Aplicaciones para el celular',
    'svc.a1d': 'Aplicaciones que la gente abre en el celular todos los días, pensadas para el pulgar, con barra inferior y pantallas que se sienten nativas.',
    'svc.a1e': 'SumaRitmo',
    'svc.s1': 'Simuladores y herramientas',
    'svc.s1d': 'Entrenamientos interactivos, calculadoras y herramientas internas que miden lo importante, con cada pantalla igual a la real.',
    'svc.s1e': 'Calibrador de pantalla',
    'svc.d1': 'Diseño y prototipos',
    'svc.d1d': 'Esquemas y diseños navegables que usted aprueba antes de escribir una línea de código, para construir sin sorpresas.',
    'svc.d1e': 'Todos los proyectos',
    'svc.h1': 'Lanzamiento y soporte',
    'svc.h1d': 'Dominio, hosting, HTTPS, avisos por correo, copias de seguridad y los ajustes que mantienen el sitio al día después del lanzamiento.',
    'svc.h1e': 'Todos los proyectos',

    'work.title': 'Construidos y en línea',
    'work.lede': 'Proyectos reales, capturados del código en funcionamiento. Cada número marca algo que diseñamos y construimos.',
    'chelart.where': 'Reparaciones y remodelación · Florida central, EE. UU.',
    'chelart.body': 'Un sitio bilingüe para un contratista de Florida que convierte visitas en solicitudes de cotización, con un historial privado de cada solicitud.',
    'chelart.c1': 'Cambia a inglés o español según el navegador del visitante, con un selector EN / ES manual.',
    'chelart.c2': 'Cotizador guiado en cuatro pasos: servicios, proyecto, plazo y contacto.',
    'chelart.c3': 'Versión para celular pensada para quien busca desde el sofá.',
    'chelart.c4': 'Panel privado con cada solicitud, avisos por correo y protección contra spam.',
    'chelart.alt1': 'Página de inicio de Chelart Construction: una casa en Florida con el título Your home, thoughtfully cared for',
    'chelart.alt2': 'Chelart Construction en un celular',
    'suma.where': 'App de deporte y bienestar · Colombia',
    'suma.body': 'Una app pensada para el celular que registra deporte, sueño, alimentación y ánimo, y da una sugerencia clara al día con su motivo.',
    'suma.c1': 'Página de inicio que explica la idea en una pantalla e invita a un piloto gratuito.',
    'suma.c2': 'Sugerencia diaria basada en reglas sencillas, siempre con un «¿por qué me dices esto?».',
    'suma.c3': 'Comparte tu logro como video animado de 1080×1920 para Instagram o TikTok.',
    'suma.c4': 'Lee capturas del reloj y archivos CSV de Garmin en el propio navegador; no se sube nada.',
    'suma.alt1': 'Página de SumaRitmo con un ciclista de montaña y el título Tu única competencia eres tú',
    'suma.alt2': 'App SumaRitmo en un celular con la sugerencia del día',
    'portal.name': 'Portal de entrenamiento para corredores',
    'portal.where': 'Entrenamiento bursátil · Colombia',
    'portal.body': 'Un portal pagado donde los corredores de bolsa practican el lanzamiento de ofertas en una réplica de la rueda, en su propia pantalla.',
    'portal.c1': 'Calibrador que detecta la resolución, la escala de Windows y cada monitor.',
    'portal.c2': 'Réplica cronometrada de la sesión real; cada intento mide desde la reacción hasta la confirmación.',
    'portal.c3': 'Administración de usuarios, licencias con vencimiento y pagos.',
    'portal.c4': 'Ranking privado dentro de cada firma.',
    'portal.alt1': 'Calibrador de pantalla que detecta resolución, escala de Windows y monitores',
    'portal.alt2': 'Inicio de sesión del portal: Entrene el lanzamiento de ofertas en su propia pantalla',
    'pend.stamp': 'Imágenes pendientes',
    'pend.body': 'Caso en preparación. Pronto, pantallas y detalles.',

    'proc.title': 'Cómo se construye un proyecto',
    'proc.lede': 'Cuatro etapas, siempre en el mismo orden. Usted aprueba cada una antes de pasar a la siguiente.',
    'proc.s1': 'Brief',
    'proc.s1d': 'Una llamada en español o en inglés. Conocemos su negocio, sus clientes y lo que el sitio o la app debe hacer.',
    'proc.s2': 'Planos',
    'proc.s2d': 'Esquemas y luego el diseño visual, en computador y celular. No se programa nada hasta que usted lo aprueba.',
    'proc.s3': 'Obra',
    'proc.s3d': 'Escribimos el código y compartimos un enlace de vista previa en nuestro servidor: usted ve el avance real, no diapositivas.',
    'proc.s4': 'Lanzamiento y soporte',
    'proc.s4d': 'Lo pasamos a su dominio con HTTPS, probamos formularios y correo, y seguimos disponibles para cambios.',
    'notes.title': 'Notas generales',
    'notes.n1': 'Todo sitio puede salir en inglés y en español, con el idioma del visitante elegido automáticamente.',
    'notes.n2': 'Colombia tiene UTC−5 todo el año: la hora del este de EE. UU. en invierno y la del centro en verano. Las llamadas caben en su jornada.',
    'notes.n3': 'Quienes diseñan su proyecto son quienes lo programan. Sin intermediarios, nada se pierde en la traducción.',
    'notes.n4': 'La versión para celular se dibuja junto con la de computador, no se acomoda al final.',

    'brief.title': 'Inicie su proyecto',
    'brief.lede': 'Cuéntenos qué necesita. Le responderemos con preguntas o un primer plan.',
    'brief.type': '¿Qué vamos a construir?',
    'brief.t1': 'Página web',
    'brief.t2': 'Aplicación web',
    'brief.t3': 'App para celular',
    'brief.t4': 'Rediseño',
    'brief.t5': 'Aún no sé',
    'brief.name': 'Su nombre',
    'brief.email': 'Correo',
    'brief.company': 'Empresa <em>(opcional)</em>',
    'brief.budget': 'Tamaño del proyecto',
    'brief.b0': 'Elija una opción',
    'brief.b1': 'Pequeño: unas pocas páginas',
    'brief.b2': 'Mediano: sitio con formularios o panel',
    'brief.b3': 'Grande: una aplicación a la medida',
    'brief.b5': 'Aún no sé',
    'brief.msg': 'Cuéntenos del proyecto',
    'brief.msgph': '¿Para quién es, qué debe hacer y hay una fecha en la que debe estar listo?',
    'brief.send': 'Enviar brief',
    'brief.alt': '¿Prefiere el correo?',
    'brief.stamp': 'Recibido',

    'foot.what': 'Estudio',
    'foot.whatv': 'Páginas web y apps',
    'foot.where': 'Con sede en',
    'foot.wherev': 'Colombia · clientes en EE. UU. y Latam',
    'foot.contact': 'Contacto',
    'foot.sheet': 'Plano',

    'msg.sending': 'Enviando…',
    'msg.ok': 'Gracias. Su brief llegó; pronto le escribimos.',
    'msg.err': 'No se pudo enviar. Revise su conexión e intente de nuevo, o escríbanos al correo de abajo.',
    'msg.invalid': 'Falta información: revise los campos marcados.',
    'title': 'Revelco — Páginas web y aplicaciones, diseñadas y construidas'
  };

  window.REVELCO_EN_MSG = {
    'msg.sending': 'Sending…',
    'msg.ok': 'Thank you. Your brief is in; we will write back soon.',
    'msg.err': 'We could not send it. Check your connection and try again, or email us at the address below.',
    'msg.invalid': 'Something is missing: check the highlighted fields.'
  };

  var lang = 'en';
  try {
    var q = new URLSearchParams(location.search).get('lang');
    var saved = localStorage.getItem('revelco-lang');
    if (q === 'es' || q === 'en') lang = q;
    else if (saved === 'es' || saved === 'en') lang = saved;
    else if ((navigator.language || '').toLowerCase().indexOf('es') === 0) lang = 'es';
  } catch (e) {}
  window.REVELCO_LANG = lang;
  root.lang = lang;
})();
