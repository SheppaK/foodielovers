<section class="auth-card">
    <h1>Track an order</h1>
    <p class="muted">Use the order reference and the email from checkout.</p>
    <form method="post" action="<?= e(url('/track')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <div class="field"><label for="order_number">Order reference</label><input id="order_number" name="order_number" required value="<?= e((string) old('order_number')) ?>"></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e((string) old('email')) ?>"></div>
        <button class="btn btn-primary" type="submit">Show status</button>
    </form>
</section>
