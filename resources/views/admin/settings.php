<form class="card" method="post" action="<?= e(url('/admin/settings')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h2>Footer and business details</h2>
    <p class="small muted">These fields appear in the site footer, the header, and receipts.</p>
    <?php foreach ([
        'business_name' => 'Business name',
        'contact_email' => 'Email',
        'contact_phone' => 'Phone',
        'business_address' => 'Address',
        'footer_visit_heading' => 'Visit column heading',
        'footer_explore_heading' => 'Explore column heading',
        'footer_social_heading' => 'Social column heading',
        'footer_copyright' => 'Copyright line',
    ] as $key => $label): ?>
        <div class="field"><label><?= e($label) ?></label><input name="<?= e($key) ?>" value="<?= e((string) ($settings[$key] ?? '')) ?>"></div>
    <?php endforeach; ?>
    <div class="field"><label>About text</label><textarea name="about_text"><?= e((string) ($settings['about_text'] ?? '')) ?></textarea></div>
    <?php foreach (['social_instagram' => 'Instagram link', 'social_facebook' => 'Facebook link', 'social_tiktok' => 'TikTok link', 'social_x' => 'X link'] as $key => $label): ?>
        <div class="field"><label><?= e($label) ?></label><input name="<?= e($key) ?>" value="<?= e((string) ($settings[$key] ?? '')) ?>" placeholder="https://"></div>
    <?php endforeach; ?>
    <h2 style="margin-top:18px">Currency</h2>
    <p class="small muted">Prices use the Zambian kwacha. The code is sent with card payments. The symbol is what customers see.</p>
    <div class="field"><label>Currency code</label><input name="currency_code" value="<?= e((string) ($settings['currency_code'] ?? 'ZMW')) ?>" maxlength="8"></div>
    <div class="field"><label>Currency symbol</label><input name="currency_symbol" value="<?= e((string) ($settings['currency_symbol'] ?? 'K')) ?>" maxlength="8"></div>
    <?php foreach (['delivery_fee' => 'Delivery fee', 'free_delivery_over' => 'Free delivery over', 'min_order_value' => 'Minimum order'] as $key => $label): ?>
        <div class="field"><label><?= e($label) ?></label><input name="<?= e($key) ?>" value="<?= e((string) ($settings[$key] ?? '')) ?>"></div>
    <?php endforeach; ?>
    <h2 style="margin-top:18px">Logo</h2>
    <?php if (!empty($settings['logo_path'])): ?>
        <img class="logo-preview" src="<?= e(asset((string) $settings['logo_path'])) ?>" alt="Current logo">
        <label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove the current logo</label>
    <?php endif; ?>
    <div class="field"><label>Upload a logo</label><input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></div>
    <p class="small muted">JPG, PNG, or WebP, up to 2 MB. It replaces the initials mark in the header, footer, and admin sidebar.</p>
    <h2 style="margin-top:18px">Theme colours</h2>
    <div class="color-grid">
        <?php foreach ([
            'theme_primary' => 'Primary orange',
            'theme_secondary' => 'Secondary orange',
            'theme_background' => 'Background',
            'theme_card' => 'Cards',
            'theme_card_secondary' => 'Secondary cards',
            'theme_text' => 'Text',
            'theme_muted' => 'Muted text',
            'theme_success' => 'Success',
            'theme_danger' => 'Danger',
        ] as $key => $label): $color = strtolower((string) ($settings[$key] ?? '#000000')); ?>
            <label class="color-field"><?= e($label) ?><input type="color" name="<?= e($key) ?>" value="<?= e($color) ?>"></label>
        <?php endforeach; ?>
    </div>
    <h2 style="margin-top:18px">Opening hours</h2>
    <?php foreach (['mon','tue','wed','thu','fri','sat','sun'] as $day): $window = $hours[$day] ?? ['10:00','22:00']; ?>
        <div class="field"><label><?= e(ucfirst($day)) ?></label><input name="<?= e($day) ?>_open" value="<?= e($window[0] ?? '10:00') ?>"><input name="<?= e($day) ?>_close" value="<?= e($window[1] ?? '22:00') ?>"></div>
    <?php endforeach; ?>
    <?php if (hasPermission('settings.manage')): ?><button class="btn btn-primary" type="submit">Save settings</button><?php endif; ?>
</form>
<?php if (hasPermission('settings.system')): ?>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/settings/system')) ?>">
    <?= csrf_field() ?>
    <h2>Mail and payments</h2>
    <p class="small muted">Current mail driver: <strong><?= e((string) env('MAIL_DRIVER', 'log')) ?></strong>. Secrets stay in the environment file. Leave password fields blank to keep the current secret.</p>
    <div class="field"><label>Mail driver</label><select name="mail_driver"><option value="log">Log (local)</option><option value="smtp" <?= env('MAIL_DRIVER') === 'smtp' ? 'selected' : '' ?>>SMTP</option></select></div>
    <div class="field"><label>SMTP host</label><input name="mail_host" value="<?= e((string) env('MAIL_HOST', '')) ?>"></div>
    <div class="field"><label>SMTP port</label><input name="mail_port" value="<?= e((string) env('MAIL_PORT', '587')) ?>"></div>
    <div class="field"><label>SMTP username</label><input name="mail_username" value="<?= e((string) env('MAIL_USERNAME', '')) ?>"></div>
    <div class="field"><label>SMTP password</label><input type="password" name="mail_password" placeholder="<?= env('MAIL_PASSWORD') ? 'Configured' : 'Not set' ?>"></div>
    <div class="field"><label>From address</label><input name="mail_from" value="<?= e((string) env('MAIL_FROM_ADDRESS', '')) ?>"></div>
    <label class="check"><input type="checkbox" name="cod" value="1" <?= filter_var(env('PAYMENT_COD_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' ?>> Cash on delivery</label>
    <label class="check"><input type="checkbox" name="coc" value="1" <?= filter_var(env('PAYMENT_COC_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' ?>> Cash on collection</label>
    <label class="check"><input type="checkbox" name="manual" value="1" <?= filter_var(env('PAYMENT_MANUAL_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' ?>> Manual payment</label>
    <label class="check"><input type="checkbox" name="flutterwave" value="1" <?= filter_var(env('FLUTTERWAVE_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' ?>> Flutterwave</label>
    <div class="field"><label>Flutterwave public key</label><input name="flutterwave_public" value="<?= e((string) env('FLUTTERWAVE_PUBLIC_KEY', '')) ?>"></div>
    <div class="field"><label>Flutterwave secret</label><input type="password" name="flutterwave_secret" placeholder="<?= env('FLUTTERWAVE_SECRET_KEY') ? 'Configured' : 'Not set' ?>"></div>
    <div class="field"><label>Webhook hash</label><input type="password" name="flutterwave_hash" placeholder="<?= env('FLUTTERWAVE_WEBHOOK_HASH') ? 'Configured' : 'Not set' ?>"></div>
    <button class="btn btn-primary" type="submit">Save system settings</button>
</form>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/settings/mail-test')) ?>">
    <?= csrf_field() ?>
    <h2>Test email</h2>
    <p class="small muted">Sends one message with the saved mail settings. With the Log driver, the message is written to the mail log instead of an inbox.</p>
    <div class="field"><label for="test_email">Send the test to</label><input id="test_email" type="email" name="test_email" required value="<?= e((string) ((\App\Core\Auth::user()['email'] ?? '') ?: env('MAIL_FROM_ADDRESS', ''))) ?>"></div>
    <button class="btn btn-dark" type="submit">Send test email</button>
</form>
<?php endif; ?>
<?php if (hasPermission('settings.system')): ?>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/settings/kcpay')) ?>">
    <?= csrf_field() ?>
    <h2>KC Pay mobile money</h2>
    <p class="small muted">The API password and private key are encrypted with AES-256-GCM. Only a SHA-256 fingerprint is shown here. Leave a secret blank to keep the saved value.</p>
    <p class="small muted">Callback URL to paste in the KC Pay dashboard: <code><?= e($kcpay['callback']) ?></code></p>
    <label class="check"><input type="checkbox" name="kcpay_enabled" value="1" <?= !empty($kcpay['enabled']) ? 'checked' : '' ?>> Accept mobile money at checkout</label>
    <div class="field"><label>Mode</label><select name="kcpay_mode"><option value="test" <?= ($kcpay['mode'] ?? '') === 'test' ? 'selected' : '' ?>>Test</option><option value="production" <?= ($kcpay['mode'] ?? '') === 'production' ? 'selected' : '' ?>>Production</option></select></div>
    <p class="small muted">Copy the product reference from KC Pay → Products. That exact value is sent as both <code>source</code> and <code>productReference</code>. “The product reference given is invalid” means it does not match a product on that account. Test mode does not charge a real wallet.</p>
    <div class="field"><label>API address</label><input name="kcpay_base_url" value="<?= e($kcpay['base_url']) ?>"></div>
    <div class="field"><label>API username</label><input name="kcpay_username" value="<?= e($kcpay['username']) ?>" autocomplete="off"></div>
    <div class="field"><label>API password</label><input type="password" name="kcpay_password" autocomplete="new-password" placeholder="<?= $kcpay['password_fp'] !== '' ? 'Saved · ' . e($kcpay['password_fp']) : 'Not set' ?>"></div>
    <div class="field"><label>Product reference</label><input name="kcpay_product_reference" value="<?= e($kcpay['product']) ?>"></div>
    <div class="field"><label>Public key</label><input name="kcpay_public_key" value="<?= e($kcpay['public_key']) ?>" autocomplete="off"></div>
    <div class="field"><label>Private key</label><input type="password" name="kcpay_private_key" autocomplete="new-password" placeholder="<?= $kcpay['private_key_fp'] !== '' ? 'Saved · ' . e($kcpay['private_key_fp']) : 'Not set' ?>"></div>
    <button class="btn btn-primary" type="submit">Save KC Pay credentials</button>
</form>
<?php endif; ?>
<?php if (hasPermission('settings.manage') || hasPermission('settings.system')): ?>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/settings/backup')) ?>" data-confirm="Download a full database backup? It includes customer accounts and should be kept private.">
    <?= csrf_field() ?>
    <h2>Database backup</h2>
    <p class="small muted">Downloads a SQL file of the whole Foodie Lovers database and keeps a copy in storage on this server.</p>
    <button class="btn btn-dark" type="submit">Download backup</button>
</form>
<?php endif; ?>
