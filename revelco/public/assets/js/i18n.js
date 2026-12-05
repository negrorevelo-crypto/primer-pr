/* Revelco Digital i18n: Spanish lives in the HTML; English lives here. Runs in <head>. */
(function () {
  var root = document.documentElement;
  root.classList.add('js');

  window.RD_EN = {
    'skip': 'Skip to content',
    'nav.services': 'Services',
    'nav.work': 'Projects',
    'nav.process': 'How we work',
    'nav.about': 'About',
    'nav.contact': 'Contact',
    'nav.open': 'Open menu',
    'lang.label': 'Language',
    'cta.talk': "Let's talk about your project",

    'hero.title': 'We turn ideas into <em>digital solutions</em>',
    'hero.lede': 'We design and build websites, apps and business software around your goals. In English and Spanish, from the first idea to launch day.',
    'hero.work': 'See projects',
    'hero.devices': 'Real Revelco Digital projects on a laptop and a phone',

    'caps.label': 'Capabilities',
    'caps.1': 'Web design',
    'caps.2': 'Apps',
    'caps.3': 'Business software',
    'caps.4': 'Business intelligence',
    'caps.5': 'Automation and AI',

    'work.title': 'Explore our projects',
    'work.lede': 'A selection of sites and apps we designed and built for companies across different industries.',
    'work.prev': 'Previous project',
    'work.next': 'Next project',
    'work.list': 'Projects',
    'p1.kind': 'Bilingual website · Florida, US',
    'p1.body': 'A website for a remodeling company that turns visits into quote requests, with a guided quote form and a private dashboard.',
    'p1.alt': 'Chelart Construction home page',
    'p2.kind': 'Wellness app · Colombia',
    'p2.body': 'A phone-first app that logs sport, sleep and food, and gives one daily suggestion with the reason behind it.',
    'p2.alt': 'ATuRitmo home page',
    'p3.name': 'Trading training portal',
    'p3.kind': 'Business platform · Colombia',
    'p3.body': 'A simulator for stockbrokers with screen calibration, licenses, payments and results per firm.',
    'p3.alt': 'Screen calibrator of the training portal',
    'pend': 'Coming soon',
    'pend.kind': 'Case study in progress',
    'work.visit': 'Visit site',
    'work.dev': 'In development',
    'p4.kind': 'Architecture website · Bogotá, Colombia',
    'p4.body': 'A website for an architecture, construction and real estate firm, with a project portfolio and quote requests.',
    'p4.alt': 'Akkos Arquitectura home page',
    'p5.kind': 'Practical app · Colombia',
    'p5.body': 'A tool that gathers opportunities from the Colombian Mercantile Exchange, filters them by status and business interest, and shows suppliers with a track record in SECOP II.',
    'p5.alt': 'Radar BMC–SECOP opportunity list',
    'p7.kind': 'Online store · Colombia',
    'p7.body': 'A store for jams, chimichurri, sauces and broths, with a catalog by category and an order built in a few steps.',
    'p7.alt': 'Charlie &amp; Co. home page',
    'p8.kind': 'Corporate website · Villavicencio, Colombia',
    'p8.body': 'A website for a construction, civil works and aggregates company, with projects and galleries, a map of its mining title, material quotes and a content manager.',
    'p8.alt': 'Revelco S.A.S. home page',
    'p6.kind': 'Web app · In development · Colombia',
    'p6.body': 'An app to grab a tinto and talk with someone new, at a café or on a video call, with mutual consent and public places only.',
    'p6.alt': 'Tinto o Miedo home page',

    'svc.title': 'Our services',
    'svc.lede': 'End-to-end digital solutions: from a corporate website to the software your company runs on.',
    's1.t': 'Web design',
    's1.d': 'Corporate sites, landing pages and commercial websites that explain what you do and bring in leads.',
    's2.t': 'Apps',
    's2.d': 'Web and mobile apps, and business systems built around how you operate.',
    's3.t': 'E-commerce',
    's3.d': 'Online stores, catalogs and payment gateways to sell and run your business online.',
    's4.t': 'Business software',
    's4.d': 'ERP, CRM, admin platforms and SaaS products with users, roles and reports.',
    's5.t': 'Business intelligence',
    's5.d': 'Dashboards, data analysis and information systems to decide with clear numbers.',
    's6.t': 'Automation',
    's6.d': 'Integrations between systems, AI agents and process automation that save time.',
    's7.t': 'UX/UI design',
    's7.d': 'Interface and user-experience design, with prototypes you approve before development.',
    's8.t': 'Have another idea?',
    's8.d': "If it's not on the list, tell us. We'll look at it with you.",

    'proc.title': 'How we work',
    'proc.lede': 'A clear method, with your approval at every stage.',
    'st1.t': 'Discovery',
    'st1.d': 'We learn your business, your customers and what the solution must achieve.',
    'st2.t': 'Design',
    'st2.d': 'Prototypes and visual design for desktop and phone. Nothing is built without your sign-off.',
    'st3.t': 'Development',
    'st3.d': 'We build it and share real progress you can try along the way.',
    'st4.t': 'Launch and support',
    'st4.d': 'We go live, check that everything works and stay with you for changes and improvements.',

    'about.backed': 'A Revelco company',
    'about.title': 'Corporate backing, technology vision',
    'about.lede': 'Revelco Digital is the digital-solutions division of Revelco S.A.S., a Colombian construction and aggregates company. We bring the discipline of a construction site to every digital project: planning, delivery and accountability.',
    'v1.t': 'Bilingual',
    'v1.d': 'We work in English and Spanish, and your sites can ship in both.',
    'v2.t': 'On your hours',
    'v2.d': 'Colombia runs on UTC−5 all year: the same working day as much of the United States.',
    'v3.t': 'From idea to product',
    'v3.d': 'We help you develop and improve your idea. The same team designs it and builds it, start to finish.',
    'v4.t': 'Corporate trust',
    'v4.d': 'The backing of Revelco S.A.S., an incorporated Colombian company.',

    'ct.title': "Let's talk about your project",
    'ct.lede': "Tell us what you need and we'll reply with questions or a first proposal.",
    'ct.alt': 'Or email us at',
    'f.type': 'What do you need?',
    'f.t1': 'Website',
    'f.t2': 'App',
    'f.t3': 'E-commerce',
    'f.t4': 'Business software',
    'f.t5': 'Business intelligence',
    'f.t6': 'Automation',
    'f.t7': 'Not sure yet',
    'f.name': 'Name',
    'f.email': 'Email',
    'f.company': 'Company (optional)',
    'f.size': 'Project size',
    'f.s0': 'Choose one',
    'f.s1': 'Small: a few pages',
    'f.s2': 'Medium: site with forms or a dashboard',
    'f.s3': 'Large: custom app or software',
    'f.s4': 'Not sure yet',
    'f.msg': 'Tell us about the project',
    'f.msgph': 'Who is it for, what should it do, and is there a date it must be ready?',
    'f.send': 'Send message',

    'foot.tag': 'Design, development and digital solutions. A Revelco company.',
    'foot.nav': 'Footer',
    'foot.where': 'Colombia · clients in Latin America and the US',

    'title': 'Revelco Digital — We turn ideas into digital solutions'
  };

  window.RD_MSG = {
    es: { sending: 'Enviando…', ok: 'Gracias. Recibimos tu mensaje y pronto te escribimos.', err: 'No se pudo enviar. Revisa tu conexión e inténtalo de nuevo, o escríbenos al correo.', invalid: 'Falta información: revisa los campos marcados.' },
    en: { sending: 'Sending…', ok: "Thank you. We got your message and will write back soon.", err: 'We could not send it. Check your connection and try again, or email us.', invalid: 'Something is missing: check the highlighted fields.' }
  };

  var lang = 'es';
  try {
    var q = new URLSearchParams(location.search).get('lang');
    var saved = localStorage.getItem('rd-lang');
    if (q === 'es' || q === 'en') lang = q;
    else if (saved === 'es' || saved === 'en') lang = saved;
    else if ((navigator.language || 'es').toLowerCase().indexOf('es') !== 0) lang = 'en';
  } catch (e) {}
  window.RD_LANG = lang;
  root.lang = lang;
})();
