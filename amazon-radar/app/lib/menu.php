<?php
/**
 * Menú del radar ordenado por etapas del trabajo: encontrar → elegir → recomendar.
 * Lo usan la barra lateral (layout-app) y el «Mapa del radar» de la ayuda.
 * Cada elemento: clave => [título, enlace, ícono, qué hace (corto), para qué sirve (ayuda)].
 */
function nav_groups(array $user): array
{
    $publicHref = !empty($user['public_enabled'])
        ? url('perfil', ['u' => $user['slug']] + (locale() !== default_locale() ? ['lang' => locale()] : []))
        : url('mi_perfil');
    $account = [
        'mi_perfil' => [t('nav.profile'), url('mi_perfil'), 'profile', t('navd.mi_perfil'), t('helpm.mi_perfil')],
        'afiliacion' => [t('nav.affiliate'), url('afiliacion'), 'link', t('navd.afiliacion'), t('helpm.afiliacion')],
    ];
    if (!empty($user['is_admin'])) {
        $account['invitaciones'] = [t('nav.invites'), url('invitaciones'), 'users', t('navd.invitaciones'), t('helpm.invitaciones')];
    }
    return [
        'inicio' => ['', ['panel' => [t('nav.dashboard'), url('panel'), 'home', t('navd.panel'), t('helpm.panel')]]],
        'find' => [t('navg.find'), [
            'importar' => [t('nav.import'), url('importar'), 'camera', t('navd.importar'), t('helpm.importar')],
            'radar' => [t('nav.products'), url('radar'), 'box', t('navd.radar'), t('helpm.radar')],
        ]],
        'choose' => [t('navg.choose'), [
            'guardados' => [t('nav.saved'), url('radar', ['guardados' => '1']), 'saved', t('navd.guardados'), t('helpm.guardados')],
            'comparar' => [t('nav.compare'), url('comparar'), 'compare', t('navd.comparar'), t('helpm.comparar')],
        ]],
        'recommend' => [t('navg.recommend'), [
            'publicaciones' => [t('nav.posts'), url('publicaciones'), 'posts', t('navd.publicaciones'), t('helpm.publicaciones')],
            'publica' => [t('nav.public_page'), $publicHref, 'external', t('navd.publica'), t('helpm.publica')],
        ]],
        'account' => [t('navg.account'), $account],
        'help' => [t('navg.help'), ['ayuda' => [t('nav.help_long'), url('ayuda'), 'help', t('navd.ayuda'), t('helpm.ayuda')]]],
    ];
}
