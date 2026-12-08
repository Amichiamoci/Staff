<?php 
assert(defined('SITE_NAME') && is_string(SITE_NAME)); 
?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title>Connessione assente - <?= htmlspecialchars(SITE_NAME) ?></title>
    <style>
        :root {
            color-scheme: light dark;
            font: 1rem/1.5 system-ui, sans-serif;
        }
        body {
            margin: 0;
            min-height: 100svh;
            display: grid;
            place-items: center;
        }
        main {
            max-width: 32rem;
            padding: max(2rem, env(safe-area-inset-top)) max(2rem, env(safe-area-inset-right)) max(2rem, env(safe-area-inset-bottom)) max(2rem, env(safe-area-inset-left));
        }
        svg {
            width: 5rem;
        }
        button {
            background: #fb8311;
            color: #181818;
            padding: .65rem 1rem;
            border: 0;
            border-radius: .4rem;
            font: inherit;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <main>
        <?php readfile(dirname(__DIR__, 2) . '/Public/images/logo/icon.svg'); ?>
        <h1>Connessione assente</h1>
        <p>Per accedere al portale serve una connessione a Internet. Controlla la rete e riprova.</p>
        <button
            type="button"
            title="Riprova a connetterti al portale"
        >Riprova</button>
    </main>
    <script>
        document.querySelector('button').addEventListener('click', () => location.reload());
    </script>
</body>
</html>
