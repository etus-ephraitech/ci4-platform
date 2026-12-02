<?php
/**
 * @var CodeIgniter\View\View $this
 * @var array<string, int>    $counts     centrally: the platform's own staff
 * @var array<string, string> $roles
 * @var bool                  $atCentral  multi-tenant, no workspace selected
 * @var array<string, string> $workspaces slug => name (central)
 * @var int                   $misplaced  accounts with workspace roles given platform-wide (central)
 * @var array{used: int, limit: int}|null $seats in a workspace whose plan caps staff
 */
?>
<?= $this->extend('Ephraitech\Platform\Views\layouts\app') ?>

<?= $this->section('actions') ?>
<?php if (can('users.create')): ?>
    <a class="btn btn-primary" href="<?= url_to('users.staff.new') ?>"><i class="bi bi-person-plus me-1"></i>Add staff member</a>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (($seats ?? null) !== null): ?>
    <p class="<?= $seats['used'] >= $seats['limit'] ? 'alert alert-warning' : 'eos-muted' ?>" role="note"><?= (int) $seats['used'] ?> of <?= (int) $seats['limit'] ?> staff accounts on this plan<?= $seats['used'] >= $seats['limit'] ? ': all are in use. Remove someone who has left, or ask for a bigger plan, to add another.' : '.' ?></p>
<?php endif ?>
<?php if ($atCentral): ?>
    <p class="eos-muted">Your own staff: people with a platform role. Each workspace adds and manages its own staff from inside the workspace; choose <strong>Workspace staff</strong> or a workspace below to see them.</p>
    <?php if ($misplaced > 0): ?>
        <div class="alert alert-danger" role="alert">
            <strong><?= $misplaced ?> <?= $misplaced === 1 ? 'account holds' : 'accounts hold' ?> a workspace role or permission given platform-wide</strong>, so it holds in every workspace. Open each (they are marked "every workspace") and choose <strong>Take away platform-wide access</strong>, then add them inside their own workspace.
        </div>
    <?php endif ?>
<?php endif ?>
<dl class="eos-stats">
    <div><dt>Active</dt><dd><?= (int) ($counts['active'] ?? 0) ?></dd></div>
    <div><dt>Suspended</dt><dd><?= (int) ($counts['suspended'] ?? 0) ?></dd></div>
    <div><dt>Deactivated</dt><dd><?= (int) ($counts['inactive'] ?? 0) ?></dd></div>
</dl>

<section class="eos-panel">
    <div class="eos-filters eos-filters-inline">
        <?php if ($atCentral): ?>
            <div>
                <label class="form-label" for="f-who">Whose staff</label>
                <select class="form-select" id="f-who" data-eos-filter="#staff-table">
                    <option value="platform">Platform staff</option>
                    <option value="workspaces">Workspace staff</option>
                    <option value="all">Everyone</option>
                    <option value="none">No access anywhere</option>
                    <?php if ($workspaces !== []): ?>
                        <optgroup label="One workspace">
                            <?php foreach ($workspaces as $slug => $name): ?>
                                <option value="<?= esc($slug, 'attr') ?>"><?= esc($name) ?></option>
                            <?php endforeach ?>
                        </optgroup>
                    <?php endif ?>
                </select>
            </div>
        <?php endif ?>
        <div>
            <label class="form-label" for="f-status">Status</label>
            <select class="form-select" id="f-status" data-eos-filter="#staff-table">
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
                <option value="inactive">Deactivated</option>
                <option value="">All</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="f-role">Role</label>
            <select class="form-select" id="f-role" data-eos-filter="#staff-table">
                <option value="">Any role</option>
                <?php foreach ($roles as $key => $title): ?>
                    <option value="<?= esc($key, 'attr') ?>"><?= esc($title) ?></option>
                <?php endforeach ?>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table id="staff-table" class="table eos-table align-middle w-100">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email and phone</th>
                    <th scope="col"><?= $atCentral ? 'Platform roles' : 'Roles' ?></th>
                    <?php if ($atCentral): ?><th scope="col">Workspaces</th><?php endif ?>
                    <th scope="col">Status</th>
                    <th scope="col">Last sign-in</th>
                </tr>
            </thead>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var query = new URLSearchParams(window.location.search);
    var role = query.get('role');
    var who = document.getElementById('f-who');
    if (role) {
        document.getElementById('f-role').value = role;
        document.getElementById('f-status').value = '';
    }
    if (who && query.get('who') && who.querySelector('option[value="' + CSS.escape(query.get('who')) + '"]')) {
        who.value = query.get('who');
    }
})();
EOS.table('#staff-table', <?= json_encode(url_to('users.staff.data')) ?>, [
    null, { orderable: false }, { orderable: false },<?= $atCentral ? ' { orderable: false },' : '' ?> null, null
], function () {
    var who = document.getElementById('f-who');
    return {
        status: document.getElementById('f-status').value,
        role: document.getElementById('f-role').value,
        who: who ? who.value : ''
    };
});
</script>
<?= $this->endSection() ?>
