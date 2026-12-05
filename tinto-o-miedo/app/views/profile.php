<div class="hello">
    <?= avatar($me['display_name'], $me['id'], 'lg') ?>
    <div><h1>Tu perfil</h1><p class="muted">Otras personas ven tu nombre, avatar, ciudad e intereses. Tu correo, nunca.</p></div>
</div>
<form class="form" method="post" action="/perfil">
    <?= csrfField() ?>
    <div class="panel stack">
        <div class="field">
            <label for="profile_name">Nombre de perfil</label>
            <input id="profile_name" name="profile_name" type="text" minlength="2" maxlength="40" value="<?= e($me['display_name']) ?>" required>
            <span class="hint">Puede repetirse: no hace falta un nombre único.</span>
        </div>
        <p class="hint">Foto: por ahora usamos un avatar con tus iniciales. Subir foto llegará en una próxima versión.</p>
    </div>

    <div class="panel stack" id="ciudad">
        <h2>Ciudad</h2>
        <p class="muted small">Es necesaria para activar tu disponibilidad. Nunca usamos tu ubicación exacta.</p>
        <div class="choices">
            <?php if ($city): ?>
                <label class="choice"><input type="radio" name="city_choice" value="keep" checked><span><strong><?= e(cityLabel($city)) ?></strong><span class="hint">Ciudad actual</span></span></label>
            <?php elseif (!$me['city_opt_out']): ?>
                <input type="hidden" name="city_choice" value="keep">
            <?php endif; ?>
            <label class="choice"><input type="radio" name="city_choice" value="none"<?= !$city && $me['city_opt_out'] ? ' checked' : '' ?>><span><strong>Prefiero no especificar la ciudad</strong><span class="hint">Tu disponibilidad quedará apagada.</span></span></label>
        </div>
        <div class="field">
            <label for="city-search"><?= $city ? 'Cambiar de ciudad' : 'Buscar ciudad' ?></label>
            <input id="city-search" type="search" name="ciudad" value="<?= e($term) ?>" placeholder="Escribe al menos 2 letras" autocomplete="off" data-city-search form="city-search-form">
            <button class="btn btn--ghost btn--sm" type="submit" form="city-search-form" data-city-button>Buscar</button>
        </div>
        <div class="choices" data-city-results aria-live="polite">
            <?php foreach ($results as $c): ?>
                <label class="choice"><input type="radio" name="city_choice" value="<?= (int) $c['id'] ?>"><span><?= e(cityLabel($c)) ?></span></label>
            <?php endforeach; ?>
            <?php if ($term !== '' && !$results): ?><p class="hint">No encontramos «<?= e($term) ?>» en el catálogo.</p><?php endif; ?>
        </div>
        <p class="hint"><?= $geonames ? 'Datos de ciudades: GeoNames (geonames.org), licencia CC BY 4.0.' : 'Catálogo provisional de ciudades de Colombia mientras se aprueba la carga del catálogo internacional.' ?></p>
    </div>

    <div class="panel stack">
        <h2>Intereses <span class="hint">(opcional, hasta 8)</span></h2>
        <p class="muted small">Sirven para priorizar personas con gustos en común. No excluyen a nadie.</p>
        <div class="chips">
            <?php foreach ($interests as $i): ?>
                <label class="chip-check"><input type="checkbox" name="interests[]" value="<?= (int) $i['id'] ?>"<?= in_array((int) $i['id'], $mine, true) ? ' checked' : '' ?>><span><?= e($i['label']) ?></span></label>
            <?php endforeach; ?>
        </div>
    </div>
    <button class="btn btn--block" type="submit">Guardar perfil</button>
</form>
<form id="city-search-form" method="get" action="/perfil#ciudad"></form>

<section class="section">
    <ul class="list">
        <li class="row"><?= icon('settings') ?><div class="row__main"><a class="row__cover" href="/ajustes"><p class="row__title">Ajustes de la cuenta</p></a><p class="row__meta">Correo de recordatorios, contraseña, bloqueos y cierre de cuenta</p></div></li>
        <?php if ($me['role'] === 'moderator'): ?>
            <li class="row"><?= icon('shield') ?><div class="row__main"><a class="row__cover" href="/moderacion"><p class="row__title">Moderación</p></a><p class="row__meta">Denuncias y apelaciones</p></div></li>
        <?php endif; ?>
    </ul>
</section>
