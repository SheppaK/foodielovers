<?php \App\Core\View::partial('components/account-nav'); ?>
<form class="card" method="post" action="<?= e(url('/account/profile')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h1>Profile</h1>
    <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" value="<?= e((string) old('first_name', $user['first_name'])) ?>"><?= field_error('first_name') ?></div>
    <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="<?= e((string) old('last_name', $user['last_name'])) ?>"><?= field_error('last_name') ?></div>
    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="<?= e((string) old('phone', $user['phone'])) ?>"><?= field_error('phone') ?></div>
    <div class="field"><label for="avatar">Photo</label><input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></div>
    <p class="small muted">Email stays <?= e($user['email']) ?>. Contact the store if it needs to change.</p>
    <button class="btn btn-primary" type="submit">Save profile</button>
</form>
