<?php
/**
 * One's own profile picture.
 *
 * @var CodeIgniter\View\View          $this
 * @var Ephraitech\Auth\Entities\User $user
 */
use Ephraitech\Platform\Users\Libraries\Photos;

$has = Photos::url($user->photo ?? null) !== null;
?>
<?= $this->extend('Ephraitech\Platform\Views\layouts\app') ?>

<?= $this->section('content') ?>
<section class="eos-panel" style="max-width: 34rem" aria-labelledby="photo-title">
    <h2 class="eos-section-title" id="photo-title">Your photo</h2>
    <div class="d-flex align-items-center gap-3 mb-3">
        <?= avatar($user, 'xl') ?>
        <p class="eos-muted mb-0">Shown beside your name across the system, so colleagues know who did what.<?= $has ? '' : ' Until you add one, your initials show.' ?></p>
    </div>
    <form method="post" action="<?= url_to('users.photo.mine.save') ?>" enctype="multipart/form-data" class="eos-form">
        <?= csrf_field() ?>
        <label class="form-label" for="photo"><?= $has ? 'A new photo' : 'Photo' ?></label>
        <input class="form-control" id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-describedby="photo-help">
        <div class="form-text" id="photo-help">JPEG, PNG or WebP, up to <?= Photos::MAX_BYTES / 1024 / 1024 ?> MB. The middle of the picture is used, as a square: a head-and-shoulders photo works best.</div>
        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-upload me-1"></i>Save photo</button>
    </form>
    <?php if ($has): ?>
        <form method="post" action="<?= url_to('users.photo.mine.remove') ?>" class="mt-3" data-eos-confirm="Remove your photo?" data-eos-confirm-label="Remove">
            <?= csrf_field() ?>
            <button class="btn btn-link text-danger p-0" type="submit">Remove photo</button>
        </form>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
