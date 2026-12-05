<?php
/**
 * @var string $formAction  @var array $hidden  @var ?string $fixedKind  @var ?array $defaultCity  @var array $cities  @var string $submitLabel
 */
$fixedKind = $fixedKind ?? null;
$fid = substr(md5($formAction), 0, 6);
$minDate = (new DateTimeImmutable('now', new DateTimeZone($defaultCity['timezone'] ?? 'America/Bogota')))->format('Y-m-d');
?>
<form class="form" method="post" action="<?= e($formAction) ?>" data-plan-form>
    <?= csrfField() ?>
    <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>"><?php endforeach; ?>
    <?php if ($fixedKind === null): ?>
        <fieldset class="field">
            <legend class="legend">Modalidad</legend>
            <div class="seg">
                <label><input type="radio" name="kind" value="in_person" checked><span><?= icon('cup') ?>En persona</span></label>
                <label><input type="radio" name="kind" value="call"><span><?= icon('video') ?>Llamada</span></label>
            </div>
        </fieldset>
    <?php else: ?>
        <input type="hidden" name="kind" value="<?= e($fixedKind) ?>">
    <?php endif; ?>

    <div class="field">
        <label for="pf-city-<?= $fid ?>">Ciudad de la cita</label>
        <?php if ($cities): ?>
            <select id="pf-city-<?= $fid ?>" name="city_id">
                <?php foreach ($cities as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $defaultCity && (int) $defaultCity['id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e(cityLabel($c)) ?></option><?php endforeach; ?>
            </select>
        <?php else: ?>
            <input type="hidden" name="city_id" value="<?= (int) ($defaultCity['id'] ?? 0) ?>">
            <p id="pf-city-<?= $fid ?>"><?= e(cityLabel($defaultCity)) ?></p>
        <?php endif; ?>
        <span class="hint">La hora se entiende en la zona horaria de esta ciudad.</span>
    </div>
    <div class="dob dob--2">
        <label>Fecha<input type="date" name="date" min="<?= e($minDate) ?>" required></label>
        <label>Hora<input type="time" name="time" step="900" required></label>
    </div>

    <?php if ($fixedKind === null || $fixedKind === 'in_person'): ?>
    <div class="stack" data-kind="in_person">
        <div class="field">
            <label for="pf-place-<?= $fid ?>">Lugar público</label>
            <input id="pf-place-<?= $fid ?>" name="place_name" type="text" maxlength="120" placeholder="Ej.: Café de la plaza, biblioteca, centro comercial">
        </div>
        <div class="field">
            <label for="pf-addr-<?= $fid ?>">Dirección o referencia <span class="hint">(opcional)</span></label>
            <input id="pf-addr-<?= $fid ?>" name="place_address" type="text" maxlength="200">
        </div>
        <label class="check"><input type="checkbox" name="public_place" value="1"><span>Es un lugar público y concurrido. No es una vivienda ni un domicilio privado.</span></label>
    </div>
    <?php endif; ?>
    <?php if ($fixedKind === null): ?>
    <div class="stack" data-kind="call">
        <div class="field">
            <label for="pf-prov-<?= $fid ?>">Servicio de llamada</label>
            <select id="pf-prov-<?= $fid ?>" name="provider">
                <option value="zoom">Zoom (recomendado)</option>
                <option value="meet">Google Meet</option>
                <option value="teams">Microsoft Teams</option>
            </select>
            <span class="hint">Si aceptan, tú crearás un enlace nuevo en ese servicio y lo añadirás aquí. La app no graba ni ve la llamada.</span>
        </div>
    </div>
    <?php endif; ?>
    <button class="btn btn--block" type="submit"><?= e($submitLabel) ?></button>
</form>
