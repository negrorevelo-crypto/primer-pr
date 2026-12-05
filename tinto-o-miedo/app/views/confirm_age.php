<div class="head"><h1>Un paso pendiente</h1><p class="lead">Tu cuenta se creó antes de que pidiéramos confirmar la mayoría de edad. Escribe tu fecha de nacimiento: solo guardamos que eres mayor de 18, no la fecha.</p></div>
<form class="form panel" method="post" action="/confirmar-edad">
    <?= csrfField() ?>
    <fieldset><legend class="legend">Fecha de nacimiento</legend>
        <div class="dob">
            <label>Día<input type="number" name="day" min="1" max="31" inputmode="numeric" required></label>
            <label>Mes<select name="month" required><option value="">Mes</option><?php foreach (MESES as $i => $m): ?><option value="<?= $i + 1 ?>"><?= e(ucfirst($m)) ?></option><?php endforeach; ?></select></label>
            <label>Año<input type="number" name="year" min="1900" max="<?= date('Y') ?>" inputmode="numeric" required></label>
        </div>
    </fieldset>
    <label class="check"><input type="checkbox" name="accept_terms" value="1" required><span>Acepto las <a href="/condiciones">condiciones</a> y la <a href="/privacidad">política de privacidad</a>.</span></label>
    <button class="btn btn--block" type="submit">Continuar</button>
</form>
