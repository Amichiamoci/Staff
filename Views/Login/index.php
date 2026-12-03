<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($message) && is_string($message), 'var $message not valid');
assert(isset($login_providers) && is_array($login_providers));
assert(!isset($email) || is_string($email), 'var $email not valid');

?>

<h1>
    Accedi al portale
</h1>

<form
    method="post"
    id="login-form"
>
    <div class="form-floating mb-3">
        <input
            required
            type="email"
            class="form-control"
            id="email"
            autocomplete="username"
            spellcheck="false"
            name="email"
            placeholder="..."
            value="<?= empty($email) ? '' : htmlspecialchars(string: $email) ?>"
        >
        <label for="email">Email</label>
        <div class="invalid-feedback">
            Per favore, immetti un indirizzo email
        </div>
    </div>
    <div class="form-floating">
        <input
            required
            type="password"
            class="form-control"
            id="password"
            name="password"
            placeholder="Password"
            autocomplete="current-password"
        >
        <label for="password">Password</label>
        <div class="invalid-feedback">
            Per favore, immetti una password
        </div>
        <div class="form-text">
            Password dimenticata?
            Clicca
            <a  href="<?= $P ?>/user/password_recover"
                class="link-underline link-underline-opacity-0 link-primary"
                title="Recupera la password"
            >
                qui
            </a>
        </div>
    </div>

    <?php if (!empty($message)) { ?>
        <div class="col mt-2">
            <div
                class="alert alert-warning user-select-none"
                role="alert"
            >
                <strong>
                    <i class="bi bi-exclamation-triangle"></i>
                </strong>    
                <?= htmlspecialchars(string: $message) ?>
            </div>
        </div>
    <?php } ?>

    <div class="col-12 mt-2">
        <button
            class="btn btn-primary g-recaptcha"
            type="submit"
            <?php if (!empty(RECAPTCHA_PUBLIC_KEY)) { ?>
            data-sitekey="<?= RECAPTCHA_PUBLIC_KEY ?>"
            data-callback="recaptchaCallback"
            data-action="login"
            <?php } ?>
            title="Accedi"
        >
            Accedi
        </button>
    </div>
</form>

<?php if ($login_providers !== []) { ?>
    <nav
        class="d-flex flex-wrap gap-2 mt-4"
        aria-label="Altri metodi di accesso"
    >
        <?php foreach ($login_providers as $name) { ?>
            <a  href="<?= $P ?>/login/oauth?provider=<?= rawurlencode(strtolower($name)) ?>"
                class="btn border focus-ring d-inline-flex align-items-center gap-2"
                title="Accedi con <?= htmlspecialchars($name) ?>"
                data-no-swup
            >
                <img
                    src="<?= $P ?>/images/oidc/<?= rawurlencode(strtolower($name)) ?>.svg"
                    width="20"
                    height="20"
                    alt="Logo <?= htmlspecialchars($name) ?>"
                >
                Accedi con <?= htmlspecialchars($name) ?>
            </a>
        <?php } ?>
    </nav>
<?php } ?>

<?php if (!empty(RECAPTCHA_PUBLIC_KEY)) { ?>
    <script>
        function recaptchaCallback() {
            $('#login-form').submit();
        }
    </script>
    <script
        src="https://www.google.com/recaptcha/enterprise.js?render=<?= RECAPTCHA_PUBLIC_KEY ?>"
        async
        defer
    ></script>
<?php } ?>
