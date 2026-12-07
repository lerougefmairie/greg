<?php
$register = ($_GET['account'] ?? '') === 'register' || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register');
?>
<section class="auth-card" aria-labelledby="auth-title">
    <a class="auth-logo" href="fred.php" aria-label="Fred, accueil"><img src="fred/assets/fred-logo-griffonne.png?v=3" alt="Fred escrime-info.com" width="192" height="96"></a>
    <div class="auth-content">
        <h1 id="auth-title"><?= $register ? 'Créer un compte' : 'Connexion' ?></h1>
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?=h($error)?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert alert-success" role="status"><?=h($notice)?></div><?php endif; ?>
        <?php if ($dbError): ?>
            <div class="alert alert-warning" role="status">Connexion momentanément indisponible.</div>
        <?php else: ?>
        <form method="post" action="fred.php<?= $register ? '?account=register' : '' ?>">
            <?=$csrf?>
            <input type="hidden" name="action" value="<?= $register ? 'register' : 'login' ?>">
            <?php if ($register): ?>
            <div class="form-group"><label for="auth-name">Nom</label><input class="form-control" id="auth-name" name="name" maxlength="100" autocomplete="name" required></div>
            <?php endif; ?>
            <div class="form-group"><label for="auth-email">E-mail</label><input class="form-control" id="auth-email" name="email" type="email" maxlength="190" autocomplete="username" required></div>
            <div class="form-group"><label for="auth-password">Mot de passe<?= $register ? ' (12 caractères minimum)' : '' ?></label><input class="form-control" id="auth-password" name="password" type="password" maxlength="72" <?= $register ? 'minlength="12" autocomplete="new-password"' : 'autocomplete="current-password"' ?> required></div>
            <?php if ($register): ?>
            <div class="form-group"><label for="auth-confirm">Confirmer le mot de passe</label><input class="form-control" id="auth-confirm" name="password_confirm" type="password" maxlength="72" autocomplete="new-password" required></div>
            <?php endif; ?>
            <button class="btn btn-primary auth-submit" type="submit"><?= $register ? 'Créer mon compte' : 'Se connecter' ?></button>
        </form>
        <a class="auth-switch" href="fred.php<?= $register ? '' : '?account=register' ?>"><?= $register ? 'Retour à la connexion' : 'Créer un compte' ?></a>
        <?php endif; ?>
    </div>
</section>
