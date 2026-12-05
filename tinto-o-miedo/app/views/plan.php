<?php
/** @var array $plan @var ?array $other @var bool $otherClosed @var ?array $change @var ?array $feedback */
$isFuture = $plan['scheduled_at'] > nowUtc();
$status = $plan['status'];
$stampClass = ['confirmed' => 'stamp--confirmed', 'proposed' => 'stamp--pending', 'awaiting_link' => 'stamp--pending'][$status] ?? 'stamp--off';
$fresh = $status === 'confirmed' && $plan['confirmed_at'] && strtotime($plan['confirmed_at'] . ' UTC') > time() - 60;
$cityRow = $city ? $city + ['id' => $plan['city_id']] : null;
$hideDetails = $otherClosed && !$isFuture;
?>
<a class="back" href="/planes"><?= icon('back') ?>Planes</a>

<article class="ticket">
    <div class="ticket__top">
        <span class="stamp <?= $stampClass ?><?= $fresh ? ' stamp--fresh' : '' ?>"><?= e(planStatusLabel($status)) ?></span>
        <p class="ticket__kind actions"><?= $plan['kind'] === 'call' ? icon('video') . ' Llamada por ' . e(providerLabel($plan['call_provider'])) : icon('cup') . ' Tinto en persona' ?></p>
        <?php if ($hideDetails): ?>
            <p class="ticket__when">Hubo un encuentro con una cuenta que ya no existe</p>
        <?php else: ?>
            <h1 class="ticket__when"><?= e(ucfirst(fechaCita($plan['scheduled_at'], $plan['timezone']))) ?></h1>
            <p class="muted small">Hora de <?= e(cityLabel($cityRow)) ?></p>
            <?php if ($plan['kind'] === 'in_person'): ?>
                <p class="ticket__where"><strong><?= e($plan['place_name']) ?></strong><?= $plan['place_address'] ? '<br>' . e($plan['place_address']) : '' ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="ticket__tear"></div>
    <div class="ticket__stub">
        <?php if ($otherClosed): ?>
            <span class="muted">Cuenta cerrada</span>
        <?php else: ?>
            <div class="ticket__who"><?= avatar($other['display_name'], (int) $other['id'], 'sm') ?><div><strong><?= e($other['display_name']) ?></strong><div class="muted small"><?= $plan['mine'] ? 'Lo propusiste tú' : 'Te lo propuso' ?></div></div></div>
            <a class="btn btn--quiet btn--sm" href="/conexion?id=<?= (int) $plan['connection_id'] ?>">Ver conexión</a>
        <?php endif; ?>
    </div>
</article>

<?php /* ---------- Enlace de llamada (solo con sesión iniciada; nunca por correo) ---------- */ ?>
<?php if ($plan['kind'] === 'call' && $status === 'confirmed' && $plan['link_url'] && $isFuture): ?>
    <div class="linkbox section">
        <strong>Enlace de la llamada</strong>
        <a href="<?= e($plan['link_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($plan['link_url']) ?></a>
        <span class="small">Solo lo ven ustedes dos aquí. No compartas el enlace. La app no graba ni ve la llamada.</span>
    </div>
<?php endif; ?>

<?php /* ---------- Responder una propuesta ---------- */ ?>
<?php if ($status === 'proposed' && !$plan['mine'] && !$otherClosed): ?>
    <section class="section">
        <h2>¿Te sirve?</h2>
        <p class="muted">Vence <?= e(faltan($plan['expires_at'])) ?>. Si no respondes, la propuesta vence y la conexión sigue abierta.</p>
        <div class="actions">
            <form method="post" action="/plan/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><input type="hidden" name="decision" value="accept"><button class="btn" type="submit"><?= icon('check') ?><?= $plan['kind'] === 'call' ? 'Aceptar llamada' : 'Confirmar' ?></button></form>
            <form method="post" action="/plan/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><input type="hidden" name="decision" value="reject"><button class="btn btn--ghost" type="submit">No puedo</button></form>
        </div>
        <details class="more panel actions">
            <summary>Sugerir otro momento</summary>
            <div class="actions">
                <?php $formAction = '/plan/contrapropuesta'; $hidden = ['id' => $plan['id']]; $fixedKind = $plan['kind']; $defaultCity = $cityRow; $submitLabel = 'Enviar otra opción'; require __DIR__ . '/_plan_form.php'; ?>
            </div>
        </details>
    </section>
<?php elseif ($status === 'proposed' && $plan['mine']): ?>
    <section class="section panel">
        <h2>Esperando respuesta</h2>
        <p class="muted">La propuesta vence <?= e(faltan($plan['expires_at'])) ?>.</p>
        <form method="post" action="/plan/retirar" class="actions" data-confirm="¿Retirar esta propuesta?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit">Retirar propuesta</button></form>
    </section>
<?php endif; ?>

<?php /* ---------- Añadir enlace tras aceptar la llamada ---------- */ ?>
<?php if ($status === 'awaiting_link'): ?>
    <section class="section">
        <?php if ($plan['mine']): ?>
            <h2>Añade el enlace para confirmar</h2>
            <ol class="steps-mini actions">
                <li>Crea en <?= e(providerLabel($plan['call_provider'])) ?> una reunión nueva, solo para esta llamada.</li>
                <li>Activa sala de espera o contraseña.</li>
                <li>Desactiva grabación, transcripción y notas automáticas.</li>
                <li>Pega aquí el enlace. Solo lo verán ustedes dos con sesión iniciada.</li>
            </ol>
            <form class="form panel actions" method="post" action="/plan/enlace">
                <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
                <div class="field"><label for="link">Enlace de la reunión</label><input id="link" name="link" type="url" inputmode="url" placeholder="https://" required></div>
                <label class="check"><input type="checkbox" name="check_new" value="1" required><span>El enlace es nuevo y solo para esta llamada.</span></label>
                <label class="check"><input type="checkbox" name="check_waiting" value="1" required><span>Tiene sala de espera o contraseña.</span></label>
                <label class="check"><input type="checkbox" name="check_recording" value="1" required><span>La grabación, la transcripción y las notas automáticas están desactivadas.</span></label>
                <p class="hint">La app no puede comprobar la configuración en <?= e(providerLabel($plan['call_provider'])) ?>; confiamos en tu confirmación.</p>
                <button class="btn btn--block" type="submit">Confirmar llamada</button>
            </form>
        <?php else: ?>
            <div class="panel"><h2>Falta el enlace</h2><p class="muted">Aceptaste la llamada. Cuando la otra persona añada el enlace, la llamada quedará confirmada y te avisaremos.</p></div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php /* ---------- Cambios a un plan confirmado ---------- */ ?>
<?php if ($status === 'confirmed' && $isFuture && !$otherClosed): ?>
    <?php if ($change && $change['status'] === 'pending'): ?>
        <section class="section panel">
            <h2>Cambio pendiente</h2>
            <p>Nueva propuesta: <strong><?= e(fechaCita($change['scheduled_at'], $change['timezone'])) ?></strong><?= $change['place_name'] ? ' · ' . e($change['place_name']) : '' ?></p>
            <p class="muted small">Mientras no se acepte, sigue el plan original. Vence <?= e(faltan($change['expires_at'])) ?>.</p>
            <div class="actions">
                <?php if ((int) $change['requested_by'] === $me['id']): ?>
                    <form method="post" action="/plan/cambio/retirar" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit">Retirar cambio</button></form>
                <?php else: ?>
                    <form method="post" action="/plan/cambio/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><input type="hidden" name="decision" value="accept"><button class="btn btn--sm" type="submit">Aceptar cambio</button></form>
                    <form method="post" action="/plan/cambio/responder" class="inline"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><input type="hidden" name="decision" value="reject"><button class="btn btn--ghost btn--sm" type="submit">Mantener el original</button></form>
                <?php endif; ?>
            </div>
        </section>
    <?php elseif ($change && $change['status'] === 'awaiting_link'): ?>
        <section class="section panel">
            <h2>Cambio aceptado, falta el enlace nuevo</h2>
            <p>Nuevo horario: <strong><?= e(fechaCita($change['scheduled_at'], $change['timezone'])) ?></strong>. Hasta que se añada el enlace nuevo sigue el horario original.</p>
            <?php if ((int) $plan['link_owner_id'] === $me['id']): ?>
                <form class="form actions" method="post" action="/plan/cambio/enlace">
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
                    <div class="field"><label for="link2">Enlace nuevo</label><input id="link2" name="link" type="url" inputmode="url" placeholder="https://" required></div>
                    <label class="check"><input type="checkbox" name="check_revoked" value="1" required><span>Ya eliminé o revoqué el enlace anterior en <?= e(providerLabel($plan['call_provider'])) ?>.</span></label>
                    <label class="check"><input type="checkbox" name="check_new" value="1" required><span>El enlace es nuevo y solo para esta llamada.</span></label>
                    <label class="check"><input type="checkbox" name="check_waiting" value="1" required><span>Tiene sala de espera o contraseña.</span></label>
                    <label class="check"><input type="checkbox" name="check_recording" value="1" required><span>La grabación, la transcripción y las notas automáticas están desactivadas.</span></label>
                    <button class="btn btn--block" type="submit">Aplicar el cambio</button>
                </form>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="section">
            <details class="more panel">
                <summary>Pedir un cambio de <?= $plan['kind'] === 'call' ? 'fecha u hora' : 'fecha, hora o lugar' ?></summary>
                <p class="muted small actions">El cambio solo rige si la otra persona lo acepta dentro de 24 horas. Si no, se mantiene este plan.</p>
                <div class="actions">
                    <?php $formAction = '/plan/cambio'; $hidden = ['id' => $plan['id']]; $fixedKind = $plan['kind']; $defaultCity = $cityRow; $submitLabel = 'Pedir cambio'; require __DIR__ . '/_plan_form.php'; ?>
                </div>
            </details>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php if (in_array($status, ['confirmed', 'awaiting_link'], true) && $isFuture): ?>
    <form class="section" method="post" action="/plan/cancelar" data-confirm="¿Cancelar este plan? Avisaremos a la otra persona.">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
        <button class="btn btn--ghost" type="submit"><?= icon('x') ?>Cancelar plan</button>
        <?php if ($plan['kind'] === 'call' && $plan['link_url']): ?><p class="hint actions">Al cancelar ocultamos el enlace. Quien lo creó debe revocarlo en <?= e(providerLabel($plan['call_provider'])) ?>.</p><?php endif; ?>
    </form>
<?php endif; ?>

<?php if ($status === 'cancelled' && $plan['kind'] === 'call' && (int) $plan['link_owner_id'] === $me['id']): ?>
    <p class="note note--warn section">Esta llamada se canceló. Si aún no lo hiciste, elimina o revoca el enlace en <?= e(providerLabel($plan['call_provider'])) ?>: la app no puede hacerlo por ti.</p>
<?php endif; ?>

<?php /* ---------- Registro privado después del plan ---------- */ ?>
<?php if ($feedbackOpen): ?>
    <section class="section panel">
        <h2>¿Cómo les fue?</h2>
        <p class="muted small">Tu respuesta es privada: la otra persona no la ve. Puedes cambiarla hasta el <?= e(fechaCita(feedbackCloseAt($plan), $plan['timezone'])) ?>.</p>
        <form class="form actions" method="post" action="/plan/registro">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
            <fieldset class="field"><legend class="legend"><?= $plan['kind'] === 'call' ? '¿Ocurrió la llamada?' : '¿Ocurrió el encuentro?' ?></legend>
                <div class="seg">
                    <label><input type="radio" name="happened" value="yes"<?= ($feedback['happened'] ?? null) === 1 ? ' checked' : '' ?> required><span>Sí</span></label>
                    <label><input type="radio" name="happened" value="no"<?= ($feedback['happened'] ?? null) === 0 ? ' checked' : '' ?>><span>No</span></label>
                </div>
            </fieldset>
            <fieldset class="field"><legend class="legend">¿Repetirías?</legend>
                <div class="seg">
                    <label><input type="radio" name="repeat" value="yes"<?= ($feedback['would_repeat'] ?? null) === 1 ? ' checked' : '' ?>><span>Sí</span></label>
                    <label><input type="radio" name="repeat" value="no"<?= ($feedback['would_repeat'] ?? null) === 0 ? ' checked' : '' ?>><span>No</span></label>
                </div>
                <span class="hint">Solo si las dos personas dicen que sí, al cierre les sugeriremos otro tinto.</span>
            </fieldset>
            <button class="btn" type="submit"><?= $feedback ? 'Actualizar respuesta' : 'Guardar respuesta' ?></button>
        </form>
    </section>
<?php elseif ($mutual && !$otherClosed): ?>
    <section class="section ticket">
        <div class="ticket__top"><span class="stamp stamp--confirmed">Otro tinto</span><h2 class="actions">Las dos personas quieren repetir</h2><p class="muted">Si te provoca, propón otro plan.</p></div>
        <div class="ticket__tear"></div>
        <div class="ticket__stub"><a class="btn" href="/conexion?id=<?= (int) $plan['connection_id'] ?>">Proponer otro tinto</a></div>
    </section>
<?php endif; ?>

<?php if (!$isFuture && $plan['kind'] === 'in_person' && $status === 'confirmed' && !$feedbackOpen): ?>
    <p class="muted small section">El registro privado de este plan ya está cerrado.</p>
<?php endif; ?>
<p class="muted small section"><a href="/seguridad">Consejos para encuentros seguros</a></p>
