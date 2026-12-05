<?php /** @var int $targetId */ ?>
<details class="more">
    <summary>Seguridad</summary>
    <div class="more__body">
        <form method="post" action="/bloquear" class="inline" data-confirm="¿Bloquear a esta persona? No volverán a verse en sugerencias ni podrán enviarse propuestas.">
            <?= csrfField() ?><input type="hidden" name="user" value="<?= (int) $targetId ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= icon('ban') ?>Bloquear</button>
        </form>
        <a class="btn btn--ghost btn--sm" href="/denunciar?u=<?= (int) $targetId ?>"><?= icon('flag') ?>Denunciar</a>
    </div>
</details>
