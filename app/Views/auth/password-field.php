<?php

use App\Core\View;

$id = View::e($name);
?>
<div class="auth-field">
    <label for="<?= $id ?>"><?= View::e($label) ?></label>
    <div class="auth-password">
        <input id="<?= $id ?>" name="<?= $id ?>" type="password" autocomplete="<?= View::e($autocomplete) ?>"
               aria-describedby="<?= $id ?>-error<?= isset($hint) ? " $id-hint" : '' ?>" required>
        <button type="button" data-toggle="<?= $id ?>" aria-pressed="false"
                aria-label="Hiện <?= View::e(mb_strtolower($label)) ?>">Hiện</button>
    </div>
    <?php if (isset($hint)): ?>
        <p class="auth-hint" id="<?= $id ?>-hint"><?= View::e($hint) ?></p>
    <?php endif ?>
    <p class="auth-error" id="<?= $id ?>-error" hidden></p>
</div>
