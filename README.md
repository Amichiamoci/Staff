<p align="center">
    <img
        src="Public/images/banner/banner.svg"
        alt="Amichiamoci"
        width="512"
        height="172"
    >
</p>

# Portale Staff Amichiamoci

<div align="center">

[![Non commercial license](https://img.shields.io/badge/License-non_commercial-azure)](#-licenza)
[![Latest version](https://img.shields.io/github/release/Amichiamoci/Staff.svg?style=flat-square)](https://github.com/Amichiamoci/Staff/releases)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](composer.json)
[![MariaDB 12+](https://img.shields.io/badge/MariaDB-12%2B-003545?logo=mariadb&logoColor=white)](#preparazione-comune-per-apache-e-nginx)
[![MySQL 8+](https://img.shields.io/badge/MySQL-8%2B-4479A1?logo=mysql&logoColor=white)](#preparazione-comune-per-apache-e-nginx)

[![Website](https://img.shields.io/website?url=https%3A%2F%2Fwww.amichiamoci.it%2Fadmin)](https://www.amichiamoci.it "Vai al sito della Manifestazione")
[![Docker release](https://github.com/Amichiamoci/Staff/actions/workflows/docker.yml/badge.svg)](https://github.com/Amichiamoci/Staff/actions/workflows/docker.yml)
[![Deploy FTP](https://github.com/Amichiamoci/Staff/actions/workflows/ftp-deploy.yml/badge.svg)](https://github.com/Amichiamoci/Staff/actions/workflows/ftp-deploy.yml)

</div>

Questo repository contiene il codice sorgente del **Portale Staff**, il pannello di controllo di [Amichiamoci](https://www.amichiamoci.it), manifestazione diocesana che si svolge ogni anno a Livorno.

## ✨ Funzionalità

- Gestione delle edizioni, delle parrocchie, delle anagrafiche e delle iscrizioni, con documenti di identità, certificati medici e dati per il tesseramento CSI.
- Organizzazione dello staff con account, ruoli di commissione e referenti parrocchiali.
- Gestione di squadre, tornei, calendari, campi, risultati e classifiche.
- Invio di email con l’editor Quill integrato, consultazione delle ultime 500 email e storico completo per destinatario.
- Archivio file locale o su Google Drive con cifratura della sorgente e download soggetti ai permessi del portale.
- Inviti di Google Calendar agli eventi, inviati al gruppo Google dell’edizione, e alle partite, inviati ai giocatori.
- API opzionale per le integrazioni e attività periodiche eseguite via cron.

![Dashboard iniziale](./.github/screenshots/00.png)

<details>
<summary>Altri screenshots</summary>

<img src="./.github/screenshots/01.png" alt="Anagrafiche" title="Lista delle anagrafiche"   width="48%" style="width: 48%">
<img src="./.github/screenshots/02.png" alt="Partite"     title="Lista delle partite"       width="48%" style="width: 48%">
<img src="./.github/screenshots/03.png" alt="Segnapunti"  title="Esempio di segnapunti"     width="48%" style="width: 48%">
<img src="./.github/screenshots/04.png" alt="Statistiche" title="Altre statistiche fornite" width="48%" style="width: 48%">

</details>

## 🏗️ Architettura

```mermaid
flowchart LR
    accTitle: Architettura del Portale Staff
    accDescr: Apache o Nginx serve i file statici e inoltra le richieste al Portale Staff. Cron avvia le attività periodiche dello stesso portale, che usa il database, gli archivi e il server SMTP.

    browser["🌐 Browser"]
    webserver["🖥️ Apache/Nginx"]
    app["`🐘 **Portale Staff**`"]
    public["📂 Public/"]
    db[("🐬 MySQL/MariaDB")]
    local["📁 Archivio locale<br />(staff:///)"]
    drive["☁️ Google Drive<br />(drive:///)"]
    smtp["✉️ Server SMTP"]

    browser --> webserver
    webserver -->|File statici| public
    webserver -->|Richieste dinamiche| app
    cron["⏱️ Cron"] -->|Attività periodiche| app

    app -->|Dati del portale| db
    app -->|Documenti| local
    app -.->|🔐 Cifratura| drive
    app -->|Invio email| smtp
```

## ⚙️ Installazione

<h3>
    <img src="./.github/icons/docker.svg" alt="Docker" title="Docker" height="20" style="display: inline" />
    Docker
</h3>

Prepara un database vuoto su MariaDB 12 o successivo oppure MySQL 8 o successivo, in codifica `utf8mb4`, e un utente con permessi per creare tabelle, viste e routine.
Se il server del database è in un altro container, collega i due container alla stessa rete Docker e usa il nome del servizio come `MYSQL_HOST`.

Configura un file `.env` con le variabili descritte di seguito e limita l’accesso al file con `chmod 600 .env`.
Se il database non contiene utenti, l’inizializzazione crea un amministratore dimostrativo.
Al primo accesso, cambia la password iniziale.

```text
Email: carlo.acutis@demo.amichiamoci.it
Password: amichiamoci
```

```sh
docker pull amichiamoci/staff:latest
docker run -d --name amichiamoci-staff --network amichiamoci \
  --env-file .env --publish 127.0.0.1:8080:80 \
  --volume amichiamoci-data:/amichiamoci/data amichiamoci/staff:latest
```

Il container esegue il webserver NGINX e PHP-FPM come utente non privilegiato `amichiamoci` (UID e GID 82).
L'applicazione non esegue mai script nel volume `/amichiamoci/data`, pertanto si suggerisce di montarlo con le opzioni `noexec,nosuid,nodev`.

Tramite [Supercronic](https://github.com/aptible/supercronic) uno script cron viene eseguito ogni 30 minuti. I log dell’esecuzione si trovano a `/amichiamoci/data/log/schedule.log`. Di default utilizza l’orario fornito da `/etc/localtime`, ma è possibile fare l’override impostando la variabile d’ambiente `TZ` (es. `TZ=Europe/Rome`).

In produzione, usa un reverse proxy HTTPS che conservi l’host pubblico e imposta `SESSION_COOKIE_SECURE=1`.
Prima di aggiornare un’installazione esistente, salva un backup del database e del volume dati.

### Preparazione comune per Apache e NGINX

Installa PHP-FPM 8.4 o successivo con `mysqli`, `gd`, `mbstring`, `fileinfo` e `sodium`, Composer 2 e il client `mariadb`.
Installa le dipendenze con `composer install --no-interaction --prefer-dist --optimize-autoloader` e verifica l’ambiente con `composer check-platform-reqs`.

Esegui `php script/pwa-setup.php` a ogni rilascio per generare il service worker e la pagina offline.

Prepara un database vuoto su MariaDB 12 o successivo oppure MySQL 8 o successivo, in codifica `utf8mb4`, e configura il file `.env`, includendo le credenziali del primo amministratore.
Crea le directory `data/documenti`, `data/certificati`, `data/tmp/cron` e `data/log` e rendile scrivibili dall’utente PHP.
Esegui `php script/build-database.php` e pianifica `php /srv/amichiamoci/script/cron.php` ogni 30 minuti nel cron di sistema con l’utente PHP.

Gli esempi usano un host locale sulla porta 8080 e presuppongono che il progetto sia in `/srv/amichiamoci`.
Sostituisci il percorso del socket con quello del tuo pool PHP-FPM.
Per un’installazione pubblica configura HTTPS sul server o sul reverse proxy e imposta `DOMAIN` e `SESSION_COOKIE_SECURE=1`.

<h3>
    <img src="./.github/icons/apache.svg" alt="Apache" title="Apache" height="20" style="display: inline" />
    Apache
</h3>

Installa Apache HTTP Server e abilita i moduli rewrite, headers, proxy e proxy_fcgi.

Copia `docker/apache.htaccess` come `.htaccess` nella radice del progetto e abilita il virtual host.
Verifica la configurazione con `apachectl configtest`, quindi ricarica Apache.
Consulta la [documentazione Apache per PHP-FPM](https://httpd.apache.org/docs/2.4/mod/mod_proxy_fcgi.html).

<details>
    <summary>Esempio configurazione Apache</summary>

```apache
Listen 127.0.0.1:8080

<VirtualHost 127.0.0.1:8080>
    ServerName localhost
    DocumentRoot "/srv/amichiamoci"

    <Directory "/srv/amichiamoci">
        Options FollowSymLinks
        AllowOverride FileInfo Options=Indexes,MultiViews
        Require all granted

        <Files "index.php">
            SetHandler "proxy:unix:/run/php/php8.5-fpm.sock|fcgi://localhost/"
        </Files>
    </Directory>

    CustomLog "/var/log/apache2/amichiamoci-access.log" "%h %t %m %U %>s"
</VirtualHost>
```

</details>

<h3>
    <img src="./.github/icons/nginx.svg" alt="Nginx" title="Nginx" height="20" style="display: inline" />
    NGINX
</h3>

Installa NGINX e avvia il servizio PHP-FPM.

Aggiungi un file per il portale nella configurazione HTTP di NGINX, ad esempio `/etc/nginx/conf.d/amichiamoci.conf`.
Verifica la configurazione con `nginx -t`, quindi ricarica NGINX.
Consulta la [documentazione NGINX per FastCGI](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html).

<details>
    <summary>Esempio configurazione NGINX</summary>

```nginx
log_format amichiamoci '$remote_addr [$time_local] "$request_method $uri" $status';

server {
    listen 127.0.0.1:8080;
    server_name localhost;
    root /srv/amichiamoci;
    access_log /var/log/nginx/amichiamoci-access.log amichiamoci;

    if ($uri ~* "^/composer\\.(json|lock)$") {
        return 404;
    }

    if ($uri ~* "(^|/)\\.|\\.(php[0-9]*|phtml|phar|env|tmp|temp|bak|sql|sw[op])([./]|$)|(~|(^|/)#[^/]*#)(/|$)") {
        return 404;
    }

    location ~ ^/(?:(?:css|js|images|quill)/|(?:robots|llms)\.txt|manifest\.json|offline\.html$) {
        rewrite ^ /Public$uri last;
    }

    location ~ ^/Public/ {
        try_files $uri =404;
    }

    location / {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
}
```

</details>

## Dati di test

Genera e importa i dati sintetici su un server MariaDB di test.

```sh
php script/mock-database.php > /tmp/portale-mock.sql
mariadb --host=127.0.0.1 --user=utente_test --password < /tmp/portale-mock.sql
```

Lo script genera un nuovo database `amichiamoci` e stampa nel terminale il nome del database e le credenziali di prova.
Per scegliere un altro nome, imposta `MYSQL_DATABASE` (o `MYSQL_DATABASE_FILE`) oppure passalo come argomento allo script e usa lo stesso valore nel portale di test.

## 🔐 Variabili d’ambiente

Il portale legge le variabili dall’ambiente del processo e dal file `.env` nella radice del progetto.
I valori già presenti nell’ambiente hanno precedenza.
Per ogni variabile del portale puoi usare anche il suffisso `_FILE` per indicare un file che contiene il valore, come `MYSQL_PASSWORD_FILE=/run/secrets/mysql_password`.
La variabile diretta, se impostata, ha precedenza sulla variante `_FILE`.
Conserva credenziali e chiavi in un gestore di segreti o in un file protetto.

### 🗄️ Database

| Variabile | Uso |
| --- | --- |
| `MYSQL_HOST` | Host o nome del servizio MariaDB, predefinito `localhost`. |
| `MYSQL_PORT` | Porta MariaDB, predefinita `3306`. |
| `MYSQL_USER` | Utente MariaDB, predefinito `amichiamoci`. |
| `MYSQL_PASSWORD` | Password dell’utente MariaDB. |
| `MYSQL_DATABASE` | Nome del database del portale. |

### 🩺 Sito, accesso e diagnostica

| Variabile | Uso |
| --- | --- |
| `SITE_NAME` | Nome visualizzato nel portale e nelle email, predefinito `Amichiamoci`. |
| `ANDROID_PACKAGE` | Identificatore del pacchetto Android pubblicato su Google Play. |
| `PLAY_URL` | URL della scheda Google Play, incluso nel manifest quando è configurato anche `ANDROID_PACKAGE`. |
| `MAIN_SITE_URL` | Indirizzo del sito pubblico, predefinito `https://www.amichiamoci.it`. |
| `DOMAIN` | Host pubblico del portale, usato nei link di recupero e di tracciamento, con ripiego sull’host della richiesta o su `localhost` da CLI. |
| `SESSION_COOKIE_SECURE` | Imposta `1` per contrassegnare i cookie di sessione come sicuri anche quando HTTPS termina sul reverse proxy. |
| `OIDC_USE_HTTP` | Imposta `true` per usare callback HTTP in sviluppo locale (predefinito: HTTPS). |
| `OIDC_GOOGLE_CLIENT_ID` / `OIDC_GOOGLE_CLIENT_SECRET` | Credenziali OAuth del client web Google. |
| `OIDC_FACEBOOK_CLIENT_ID` / `OIDC_FACEBOOK_CLIENT_SECRET` | ID e segreto dell’app Facebook Login. |
| `OIDC_GITHUB_CLIENT_ID` / `OIDC_GITHUB_CLIENT_SECRET` | ID e segreto della OAuth App GitHub. |
| `RECAPTCHA_PUBLIC_KEY` | Chiave pubblica reCAPTCHA che abilita la verifica nei moduli di accesso e recupero password. |
| `RECAPTCHA_SECRET_KEY` | Chiave privata per la verifica server di reCAPTCHA quando è abilitato. |
| `LOG_ROTATING_MAX_FILES` | Numero di file giornalieri da conservare per il log delle richieste, predefinito `14`. |

Ogni provider compare nella pagina di accesso quando sono presenti entrambe le credenziali.
Registra un callback con lo stesso protocollo configurato nel portale per ciascuna app con il dominio pubblico configurato in `DOMAIN`, l’eventuale percorso di installazione e il suffisso `/login/callback/google`, `/login/callback/facebook` o `/login/callback/github`.
Il portale accetta indirizzi Gmail o Google Workspace verificati, indirizzi restituiti con il permesso Facebook `email` e indirizzi primari verificati da GitHub.
L’indirizzo deve corrispondere a un account attivo già presente nel portale.
Gli amministratori possono consultare i provider abilitati e i rispettivi client ID nel pannello Configurazione generale.

Gli errori interni sono registrati in `data/log/errors.log` e nel log PHP, che in Docker è visibile anche nell’output del container.

### Configurazione generale

Le modifiche agli interruttori in **Configurazione generale** vengono salvate singolarmente e automaticamente.
Lo switch cron HTTP è disattivato per impostazione predefinita.
Quando attivo, consente l’esecuzione di `script/cron.php` via HTTP senza autenticazione, se il server web espone quel percorso.
Il cron è disponibile anche da CLI.

### 📧 Posta elettronica

Gli amministratori possono attivare o disattivare il rilevamento delle aperture per le nuove email in **Configurazione generale**.
Il rilevamento è attivo per impostazione predefinita e i link di tracciamento senza firma già inviati continuano a funzionare.

| Variabile | Uso |
| --- | --- |
| `MAIL_OUTPUT_ADDRESS` | Indirizzo mittente impostato nelle email, necessario per l’invio. |
| `SMTP_HOST` | Nome del server SMTP, con ripiego su `localhost`. |
| `SMTP_PORT` | Porta del server configurato con `SMTP_HOST`, predefinita `25`, con TLS implicito sulla porta `465`. |
| `SMTP_USER` | Nome utente per autenticarsi sul server `SMTP_HOST`, con STARTTLS sulle porte diverse da `465`. |
| `SMTP_PASSWORD` | Password per l’autenticazione SMTP. |
| `CRON_CAPTURE_OUTGOING_ADDRESS` | Indirizzo di prova che sostituisce il destinatario delle email di compleanno e degli inviti a eventi e partite inviati dal cron. |

### 📅 Inviti agli eventi

Il cron crea una voce nel calendario principale di un account Google e invita il gruppo Google dell’edizione a ogni evento che inizia entro due giorni.
Ogni evento viene invitato una sola volta, con una durata indicativa di due ore.
Google mostra sempre i pulsanti di risposta, quindi gli eventi con iscrizione rimandano nella descrizione al modulo dell’app.
Le modifiche e le rimozioni successive all’invito vanno riportate a mano in Google Calendar.

| Variabile | Uso |
| --- | --- |
| `APP_URL` | Indirizzo dell’app pubblica per i link di iscrizione, predefinito `https://app.amichiamoci.it`. |
| `GOOGLE_CALENDAR_CLIENT_ID` | ID del client OAuth, che può essere lo stesso di Google Drive. |
| `GOOGLE_CALENDAR_CLIENT_SECRET` | Segreto del client OAuth. |
| `GOOGLE_CALENDAR_REFRESH_TOKEN` | Token OAuth con accesso offline e permesso `https://www.googleapis.com/auth/calendar.events`. |

1. Nel progetto Google Cloud abilita Google Calendar API.
2. Autorizza l’account Google che possiede il gruppo e salva il token.
   Se la schermata di consenso OAuth è in stato «Testing», il token scade dopo sette giorni.
3. Dal menu **Liste** apri **Indirizzi email**, crea il gruppo e incolla gli elenchi.
   Consenti solo ai gestori di vedere i membri e di pubblicare.
4. Salva l’indirizzo del gruppo nell’edizione.
   Gli inviti partono alla successiva esecuzione del cron e si interrompono svuotando il campo.

### ⚽ Inviti alle partite

Il cron invita i giocatori delle due squadre a ogni partita con data e ora che inizia entro due giorni.
Gli invitati non vedono gli altri indirizzi e chi non ha un’email valida non riceve l’invito.
A ogni esecuzione, il cron aggiorna le voci quando cambiano data, ora, campo o giocatori.
Le voci delle partite eliminate, senza più data o ora, oppure assegnate a tavolino prima dell’inizio vengono annullate.
Ogni esecuzione crea al massimo cinque nuove voci, per distribuire gli inviti nella giornata.
Se Google rifiuta una richiesta per i suoi limiti, il cron si ferma e riprende dall’esecuzione successiva.

Gli inviti usano le stesse variabili `GOOGLE_CALENDAR_*` degli eventi, ma non il gruppo Google.
Un amministratore li attiva da **Configurazione generale**, dove sono disattivati per impostazione predefinita.
Con `CRON_CAPTURE_OUTGOING_ADDRESS` ogni invito raggiunge solo l’indirizzo di prova e le voci già inviate ai giocatori restano invariate.

### Migrazione da v2 a v3

Per aggiornare un’installazione con dati esistenti, segui la [guida alla migrazione](MIGRATION.md).

### 📁 Archivio e Google Drive

| Variabile | Uso |
| --- | --- |
| `FILE_MAX_SIZE` | Limite applicativo in byte per ogni file caricato, predefinito `10485760` (10 MiB). |
| `VFS_DRIVE_FOLDER` | Nome della cartella di Google Drive. |
| `VFS_DRIVE_CLIENT_ID` | ID del client OAuth per Google Drive API. |
| `VFS_DRIVE_CLIENT_SECRET` | Segreto del client OAuth. |
| `VFS_DRIVE_REFRESH_TOKEN` | Token OAuth con accesso offline in lettura e scrittura alla cartella. |
| `VFS_DRIVE_BASE_KEY` | Chiave di cifratura dell’intera sorgente Drive, codificata in base64 a partire da 32 byte casuali. |

Il portale monta sempre `staff:///` sulla directory `data/`.
Quando tutte e cinque le variabili Drive sono impostate, i nuovi file vengono salvati nella sorgente cifrata `drive:///`.
Genera la chiave una sola volta con `base64_encode(random_bytes(32))` e conservala per rileggere i file.
Prima di aggiornare da una versione che cifrava i file per anagrafica, decifrali con la versione precedente e riscrivili con la chiave di sorgente mantenendo gli URI.

### ⚽ Esportazione CSI

Il sistema contiene feature per esportare gli iscritti correnti in un excel supportato dal [Centro Sportivo Italiano](https://www.centrosportivoitaliano.it "Vai al loro sito"), nostro provider assicurativo.

| Variabile | Uso |
| --- | --- |
| `LEGAL_ADDRESS` | Indirizzo legale esportato nel formato via, civico, comune, CAP e provincia, vuoto per impostazione predefinita. |
| `CODICE_COMITATO_CSI` | Codice del comitato da inserire nell’esportazione CSI. |
| `CODICE_SOCIETA_CSI` | Codice della società da inserire nell’esportazione CSI. |

### 🛠️ Build Docker

| Argomento | Uso |
| --- | --- |
| `PHP_VERSION` | Serie del runtime PHP nell’immagine, predefinita `8.5`. |
| `DEBUG_APP` | Imposta `1` durante la build per includere Xdebug e le dipendenze di sviluppo. |

## 📦 Immagini Docker disponibili

L'applicazione è disponibile come `amichiamoci/staff` su Docker Hub e come `ghcr.io/amichiamoci/staff` su GitHub Container Registry.

- [Docker Hub](https://hub.docker.com/r/amichiamoci/staff/tags)
- [GitHub Container Registry](https://github.com/orgs/Amichiamoci/packages/container/package/staff)

| Tag | Contenuto |
| --- | --- |
| `:latest` | Immagine della release più recente pubblicata. |
| `:v1.2.3` | Immagine di una specifica release, identificata dal suo numero di versione. |
| `:nighly` | Immagine di sviluppo con le modifiche più recenti, adatta alle prove. |

## 📱 Applicazione installabile (PWA)

Il portale si può aprire dal browser o installare come applicazione autonoma su smartphone, tablet e desktop.
L’accesso, i permessi e la scadenza della sessione seguono le stesse regole del sito.
Dopo l’accesso, il portale propone l’installazione nella pagina iniziale sui browser compatibili.
Se chiudi la proposta, puoi riaprirla dal piè di pagina con **Installa app**.

- **Android, Chrome e Samsung Internet.** Tocca **Installa app** e segui la richiesta del browser o le istruzioni per aggiungere il portale alla schermata Home.
- **iPhone e iPad.** Apri il portale in Safari, tocca **Condividi**, scegli **Aggiungi alla schermata Home** e conferma.
  Se disponibile, attiva **Apri come app web**.
- **Chrome ed Edge su desktop.** Usa **Installa app** o il comando di installazione nella barra degli indirizzi.
- **Safari su macOS.** Nelle versioni compatibili usa **File → Aggiungi al Dock**.
  La disponibilità dipende dalla versione di Safari e del sistema.

## 📜 Licenza

Il codice originale del _Portale Staff Amichiamoci_ è distribuito con la [PolyForm Noncommercial License 1.0.0](LICENSE.md).
La licenza consente di usare, modificare e ridistribuire il codice per finalità non commerciali secondo le condizioni indicate nel testo.
I componenti di terze parti e i servizi esterni restano soggetti alle rispettive licenze e condizioni d’uso.

Per la lista delle licenze di componenti e pacchetti di terze parti inclusi in questo progetto si veda la sezione `extra` del file `composer.json` o la pagina `/credits` del Portale stesso.

