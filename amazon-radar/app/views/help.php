<?php
/** @var array $user @var bool $hasTags @var string $publicUrl */
$publicOn = !empty($user['public_enabled']);
$a = fn (string $route, string $label, array $params = []) => raw('<a href="' . e(url($route, $params)) . '">' . e($label) . '</a>');
$b = fn (string $text) => raw('<b>' . e($text) . '</b>');
?>
<header class="page-head">
  <div>
    <h1><?= e(t('nav.help')) ?></h1>
    <p class="page-sub"><?= e(t('help.sub')) ?></p>
  </div>
</header>

<nav class="help-toc" aria-label="<?= e(t('help.toc')) ?>">
  <a href="#mapa"><?= e(t('helpm.title')) ?></a>
  <a href="#empezar"><?= e(t('help.start')) ?></a>
  <a href="#dia"><?= e(t('help.daily')) ?></a>
  <a href="#instagram">Instagram</a>
  <a href="#tiktok">TikTok</a>
  <a href="#reglas"><?= e(t('help.rules_short')) ?></a>
  <a href="#preguntas"><?= e(t('help.faq_short')) ?></a>
</nav>

<section class="panel help help-map" id="mapa">
  <h2><?= e(t('helpm.title')) ?></h2>
  <p><?= e(t('helpm.intro')) ?></p>
  <ol class="help-map-flow" aria-label="<?= e(t('helpm.flow_aria')) ?>">
    <li><b><?= e(t('navg.find')) ?></b><span><?= e(t('helpm.g_find')) ?></span></li>
    <li><b><?= e(t('navg.choose')) ?></b><span><?= e(t('helpm.g_choose')) ?></span></li>
    <li><b><?= e(t('navg.recommend')) ?></b><span><?= e(t('helpm.g_recommend')) ?></span></li>
  </ol>
  <?php $gNotes = ['inicio' => 'helpm.g_start', 'find' => 'helpm.g_find', 'choose' => 'helpm.g_choose', 'recommend' => 'helpm.g_recommend', 'account' => 'helpm.g_account'];
  foreach (nav_groups($user) as $gid => [$gTitle, $items]): if ($gid === 'help') { continue; } ?>
    <div class="help-map-group">
      <h3><?= e($gTitle !== '' ? $gTitle : t('helpm.g_start')) ?></h3>
      <?php if ($gTitle !== ''): ?><p><?= e(t($gNotes[$gid])) ?></p><?php endif; ?>
      <dl>
        <?php foreach ($items as $key => [$label, $href, $ic, $desc, $long]): ?>
          <dt><?= icon($ic) ?><a href="<?= e($href) ?>"><?= e($label) ?></a> <small>(<?= e($desc) ?>)</small></dt>
          <dd><?= e($long) ?></dd>
        <?php endforeach; ?>
      </dl>
    </div>
  <?php endforeach; ?>
</section>

<section class="panel help" id="empezar">
  <h2><?= e(t('help.start')) ?> <small><?= e(t('help.once')) ?></small></h2>

  <h3><?= e(t('help.s1_title')) ?></h3>
  <?php if ($hasTags): ?>
    <p class="help-status"><span class="badge"><?= e(t('help.ready')) ?></span> <?= e(t('help.s1_ready')) ?></p>
  <?php else: ?>
    <p class="help-status"><span class="badge badge-pending"><?= e(t('aff.pending')) ?></span> <?= e(t('help.s1_pending')) ?></p>
  <?php endif; ?>
  <ol class="steps">
    <li><?= t_html('help.go_to', ['link' => $a('afiliacion', t('nav.affiliate'))]) ?></li>
    <li><?= t('help.s1_step2') ?></li>
    <li><?= t_html('help.tap', ['what' => $b(t('aff.save'))]) ?></li>
  </ol>
  <p class="help-tip"><?= e(t('help.s1_tip')) ?></p>

  <h3><?= e(t('help.s2_title')) ?></h3>
  <?php if ($publicOn): ?>
    <p class="help-status"><span class="badge"><?= e(t('help.active')) ?></span> <?= e(t('help.s2_active')) ?></p>
    <p class="linkline"><span><?= e($publicUrl) ?></span> <button type="button" class="btn-quiet copy" data-copy="<?= e($publicUrl) ?>"><?= e(t('common.copy_link')) ?></button></p>
  <?php else: ?>
    <p class="help-status"><span class="badge badge-pending"><?= e(t('help.inactive')) ?></span> <?= e(t('help.s2_inactive')) ?></p>
  <?php endif; ?>
  <ol class="steps">
    <li><?= t_html('help.go_to', ['link' => $a('mi_perfil', t('nav.profile'))]) ?></li>
    <li><?= e(t('help.s2_step2')) ?></li>
    <li><?= t_html('help.s2_step3', ['field' => $b(t('prof.slug'))]) ?></li>
    <li><?= t_html('help.s2_step4', ['check' => $b(t('help.public_check')), 'save' => $b(t('prof.save'))]) ?></li>
  </ol>
</section>

<section class="panel help" id="dia">
  <h2><?= e(t('help.daily')) ?></h2>

  <h3><?= e(t('help.d1_title')) ?></h3>
  <p><?= e(t('help.d1_text')) ?></p>
  <ul>
    <li><?= t('help.d1_l1') ?></li>
    <li><?= t('help.d1_l2') ?></li>
    <li><?= t('help.d1_l3') ?></li>
  </ul>
  <p><?= t('help.d1_copy') ?></p>
  <p class="help-tip"><?= t('help.d1_tip') ?></p>

  <h3><?= e(t('help.d2_title')) ?></h3>
  <ol class="steps">
    <li><?= t_html('help.d2_s1', ['link' => $a('importar', t('nav.import')), 'tab' => $b(t('impv.tab_links'))]) ?></li>
    <li><?= e(t('help.d2_s2')) ?></li>
    <li><?= t_html('help.d2_s3', ['date' => $b(t('impv.date_seen_pl')), 'where' => $b(t('help.where_short'))]) ?></li>
    <li><?= t_html('help.d2_s4', ['btn' => $b(t('impv.preview_btn')), 'new' => $b(t('prev.st_new')), 'error' => $b(t('prev.st_error'))]) ?></li>
    <li><?= e(t('help.d2_s5', ['missing' => t('common.no_data')])) ?></li>
    <li><?= t_html('help.tap', ['what' => $b(t('prev.save_btn'))]) ?></li>
  </ol>

  <h3><?= e(t('help.d3_title')) ?></h3>
  <ul>
    <li><?= t_html('help.d3_l1', ['link' => $a('radar', t('nav.radar'))]) ?></li>
    <li><?= t('help.d3_l2') ?></li>
    <li><?= t_html('help.d3_l3', ['save' => $b(t('common.save')), 'link' => $a('radar', t('nav.saved'), ['guardados' => '1'])]) ?></li>
    <li><?= t_html('help.d3_l4', ['link' => $a('comparar', t('nav.compare'))]) ?></li>
  </ul>

  <h3><?= e(t('help.d4_title')) ?></h3>
  <ol class="steps">
    <li><?= t_html('help.d4_s1', ['btn' => $b(t('label.post'))]) ?></li>
    <li><?= e(t('help.d4_s2')) ?></li>
    <li><?= t_html('help.d4_s3', ['draft' => $b(t('status.borrador')), 'review' => $b(t('status.revision'))]) ?></li>
    <li><?= t_html('help.d4_s4', ['btn' => $b(t('common.copy_link'))]) ?></li>
  </ol>
  <p><?= e(t('help.d4_note')) ?></p>

  <h3 id="instagram"><?= e(t('help.ig_title')) ?></h3>
  <ul>
    <li><?= t('help.ig_l1') ?></li>
    <li><?= t('help.ig_l2') ?></li>
  </ul>

  <h3 id="tiktok"><?= e(t('help.tt_title')) ?></h3>
  <ul>
    <li><?= e(t('help.tt_l1')) ?></li>
    <li><?= e(t('help.tt_l2')) ?></li>
  </ul>

  <h3><?= e(t('help.d7_title')) ?></h3>
  <ol class="steps">
    <li><?= t_html('help.d7_s1', ['link' => $a('publicaciones', t('nav.posts'))]) ?></li>
    <li><?= t_html('help.d7_s2', ['status' => $b(t('status.publicado'))]) ?></li>
    <li><?= t_html('help.d7_s3', ['check' => $b(t('help.show_check')), 'save' => $b(t('common.save'))]) ?></li>
  </ol>
  <p><?= t_html('help.d7_note', ['btn' => $b(t('pub.view_amazon'))]) ?></p>
</section>

<section class="panel help" id="reglas">
  <h2><?= e(t('help.rules_title')) ?></h2>
  <ul>
    <li><?= t('help.r1') ?></li>
    <li><?= t('help.r2') ?></li>
    <li><?= t('help.r3') ?></li>
    <li><?= t('help.r4') ?></li>
    <li><?= t('help.r5') ?></li>
  </ul>
</section>

<section class="panel help" id="preguntas">
  <h2><?= e(t('help.faq_title')) ?></h2>
  <dl class="help-faq">
    <dt><?= e(t('help.q1')) ?></dt><dd><?= e(t('help.a1')) ?></dd>
    <dt><?= e(t('help.q2', ['missing' => t('common.no_data')])) ?></dt><dd><?= t_html('help.a2', ['btn' => $b(t('prod.add_capture'))]) ?></dd>
    <dt><?= e(t('help.q3', ['pending' => t('aff.pending')])) ?></dt><dd><?= t_html('help.a3', ['link' => $a('afiliacion', t('nav.affiliate'))]) ?></dd>
    <dt><?= t('help.q4') ?></dt><dd><?= t_html('help.a4', ['field' => $b(t('prod.aff_url'))]) ?></dd>
    <dt><?= e(t('help.q5')) ?></dt><dd><?= e(t('help.a5')) ?></dd>
  </dl>
</section>
