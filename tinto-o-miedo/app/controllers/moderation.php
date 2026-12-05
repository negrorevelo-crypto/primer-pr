<?php
declare(strict_types=1);

function pageModeration(): void
{
    $mod = requireModerator();
    render('mod_index', ['title' => 'Moderación', 'nav' => '', 'me' => $mod, 'reports' => openReports(), 'appeals' => openAppeals()]);
}

function pageModReport(): void
{
    $mod = requireModerator();
    $r = reportDetail(inputInt('id'));
    if (!$r) {
        notFound();
    }
    $history = q('SELECT action, created_at, reverted_at FROM moderation_actions WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$r['reported_id']])->fetchAll();
    render('mod_report', ['title' => 'Denuncia', 'nav' => '', 'me' => $mod, 'r' => $r, 'history' => $history]);
}

function doModReport(): void
{
    $mod = requireModerator();
    resolveReport($mod, inputInt('id'), input('outcome'), inputInt('days'), input('note'));
    flash('Denuncia cerrada.', 'success');
    redirect('/moderacion');
}

function pageModAppeal(): void
{
    $mod = requireModerator();
    $a = appealDetail(inputInt('id'));
    if (!$a) {
        notFound();
    }
    render('mod_appeal', ['title' => 'Apelación', 'nav' => '', 'me' => $mod, 'a' => $a]);
}

function doModAppeal(): void
{
    $mod = requireModerator();
    decideAppeal($mod, inputInt('id'), input('decision') === 'revert');
    flash('Apelación resuelta.', 'success');
    redirect('/moderacion');
}
