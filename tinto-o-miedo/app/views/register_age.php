<div class="head">
    <h1>Primero, tu edad</h1>
    <p class="lead">Tinto o Miedo es solo para personas mayores de 18 años. Usamos tu fecha de nacimiento para comprobarlo y <strong>no la guardamos</strong>: solo queda registrado que eres mayor de edad.</p>
</div>
<form class="form panel" method="post" action="/registro/edad">
    <?= csrfField() ?>
    <fieldset>
        <legend class="legend">Fecha de nacimiento</legend>
        <div class="dob">
            <label>Día<input type="number" name="day" min="1" max="31" inputmode="numeric" autocomplete="bday-day" required></label>
            <label>Mes
                <select name="month" autocomplete="bday-month" required>
                    <option value="">Mes</option>
                    <?php foreach (MESES as $i => $m): ?><option value="<?= $i + 1 ?>"><?= e(ucfirst($m)) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Año<input type="number" name="year" min="1900" max="<?= date('Y') ?>" inputmode="numeric" autocomplete="bday-year" required></label>
        </div>
    </fieldset>
    <button class="btn btn--block" type="submit">Continuar</button>
</form>
<p class="muted small actions">¿Ya tienes cuenta? <a href="/entrar">Entra aquí</a></p>
