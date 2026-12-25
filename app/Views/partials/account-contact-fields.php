<div class="mb-3">
    <label class="form-label" for="account-name">Họ và tên</label>
    <input class="form-control" id="account-name" name="name" maxlength="100" autocomplete="name"
           value="<?= e($page['values']['name'] ?? '') ?>" required>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label" for="account-email">Email</label>
        <input class="form-control" id="account-email" name="email" type="email" maxlength="100" autocomplete="email"
               value="<?= e($page['values']['email'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="account-phone">Số điện thoại</label>
        <input class="form-control" id="account-phone" name="phone" type="tel" maxlength="15" autocomplete="tel"
               value="<?= e($page['values']['phone'] ?? '') ?>">
    </div>
</div>
