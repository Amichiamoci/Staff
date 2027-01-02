# Migrare alla versione 3

Questa procedura aggiorna un’istanza basata sulla [versione 2](https://github.com/Amichiamoci/Staff/tree/v2) del *Portale Staff*.
Lo script legge il database indicato da `MYSQL_DATABASE` (o `MYSQL_DATABASE_FILE`) e crea sullo stesso server un database con suffisso `_v3`.
Per esempio, da `amichiamoci` crea `amichiamoci_v3`.
La sorgente e i file locali restano disponibili per il recupero.
Pianifica una finestra di manutenzione che comprenda la copia SQL, il caricamento su Drive, la verifica e il cambio di versione.

## 1. Preparare l’installazione

1. Conserva l’immagine o la revisione v2 e la configurazione necessaria per riavviarla.
   Predisponi il codice v3 e Docker Compose senza avviare il servizio web v3.
2. Ferma il portale v2, il cron e qualsiasi altro processo che possa modificare il database o i file.
   Lascia attivo il servizio database.
   Esegui un backup ripristinabile del database v2 completo e di `data/`, compresi i file in `documenti/` e `certificati/`.
   Mantieni ferme le scritture v2 anche durante eventuali tentativi successivi.
3. Nella radice di v3, rendi la directory `data/` originale disponibile al mount Compose `../data:/amichiamoci/data`.
   In `.env` imposta `MYSQL_DATABASE` sul nome **v2**, quindi verifica `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_USER` e `MYSQL_PASSWORD`.
   Nel Compose incluso l’host predefinito è `mariadb`.
   L’account deve poter leggere v2 e creare e amministrare la destinazione, compresi indici, viste, trigger e routine.
   Il nome con suffisso deve essere libero al primo avvio.
4. Configura `VFS_DRIVE_CLIENT_ID`, `VFS_DRIVE_CLIENT_SECRET`, `VFS_DRIVE_REFRESH_TOKEN`, `VFS_DRIVE_FOLDER` e `VFS_DRIVE_BASE_KEY` come indicato nel [README](README.md).
   Il token deve consentire la lettura e la scrittura nella cartella scelta e la chiave deve rappresentare 32 byte in base64.
   Conserva una copia sicura della chiave e usa la stessa configurazione per la migrazione, i tentativi successivi e il portale v3.
   Per tutta la copia, riserva la cartella Drive alla migrazione.

## 2. Avviare la copia

Esegui i comandi dalla radice del progetto v3.
Compose costruisce l’immagine dal codice corrente, avvia MariaDB se necessario, attende che sia pronto ed esegue la migrazione in un container temporaneo.

```sh
docker compose --env-file .env -f .vscode/docker-compose.yml run --build --rm staff php script/migrate-v2.php
```

Conserva l’output nella documentazione privata dell’intervento.
Gli avvisi identificano gli utenti e i file tramite gli ID dei record.
Prima della copia, la destinazione porta a 256 caratteri la colonna `token.requesting_browser` per conservare integralmente i dati storici.
La copia SQL usa una transazione e i vincoli v3.
Un errore durante il trasferimento annulla l’intera copia delle righe.
Dopo il commit inizia la fase file.

### Corrispondenza dei dati

| Tabelle v2 | Destinazione v3 e conversione |
| --- | --- |
| `tipi_documento`, `anagrafiche` | `document_type`, `person`, con ID originali, scadenze, riferimenti ai file e timestamp |
| `commissioni`, `parrocchie` | `committee`, `parish`, con ID originali |
| `edizioni`, `punteggio_parrocchia` | `edition`, `parish_score`, con l’anno al posto dell’ID edizione |
| `iscritti`, `squadre_iscritti` | `participant`, `team_participant`, con chiave anno/persona, tutore, certificato, maglia e appartenenza alla squadra |
| `sport`, `squadre`, `campi` | `sport`, `team`, `field`, con categorie sportive normalizzate e coordinate originali |
| `tipi_torneo`, `tornei`, `partecipaz_squad_torneo` | `tournament_type`, `tournament`, `tournament_team` |
| `partite`, `punteggi` | `match`, `score`, inclusi gli esiti a tavolino |
| `utenti`, `staffisti` | `user`, con ID utente, hash password, stato, privilegi, parrocchia e anagrafica |
| `ruoli_staff`, `partecipaz_staff_ediz` | `user_role`, `user_participation`, collegate all’utente e all’anno |
| `sessioni`, `token` | `login_session`, `token` per gli utenti migrati |
| `email` | `email`, con destinatario, contenuto, date e stato del tracciamento |
| `api_token`, `api_usage`, `cron` | Tabelle omonime con chiavi, contatori e pianificazioni originali |

La migrazione conserva gli attributi storici in colonne delle righe importate: `document_type.regex`, `person.document_code`, `person.self_generated`, `edition.legacy_id`, `edition.image_path`, `edition.logo_author`, `participant.legacy_id`, `sport.original_area` e `user_participation.is_referente`.
La chiave esterna `tournament.successor` conserva la relazione tra tornei, anche quando il successore ha un ID maggiore.
La copia applica i vincoli di chiave esterna anche durante la conversione degli ID edizione e iscrizione.
Le tabelle introdotte da v3 ricevono i valori iniziali dello schema v3.

Le squadre e le partecipazioni staff di prova che puntano a un’edizione assente vengono escluse dalla copia.
Per le squadre escluse vengono omessi anche i collegamenti a iscritti e tornei, le partite in cui giocavano e i relativi punteggi.
Se una squadra esclusa compare soltanto come vincitrice a tavolino, la partita viene conservata con quel riferimento nullo.
I record originali rimangono nel database v2.

### Utenti e file segnalati

L’indirizzo di accesso proviene da `utenti → staffisti → anagrafiche.email`, con spazi esterni rimossi e conversione in minuscolo.
Lo script segnala e salta gli utenti senza un collegamento univoco o con email mancante, non valida o condivisa, insieme ai record che richiedono quell’account.
L’anagrafica e le iscrizioni della persona vengono comunque trasferite.
Per ruoli o partecipazioni staff duplicati conserva il record con ID minore e segnala gli altri.

Ogni riferimento che inizia con `staff:///` in `person.document` e `participant.medical_certificate` viene cercato sotto `data/`.
Per esempio, `staff:///documenti/esempio.pdf` corrisponde a `data/documenti/esempio.pdf`.
Lo script scrive tramite VirtualFS cifrato, rilegge i byte decifrati e aggiorna il record a `drive:///documenti/esempio.pdf` solo se i contenuti coincidono.
Un file locale mancante lascia il riferimento originale e la copia prosegue.
Un file Drive già presente con contenuto identico può essere riutilizzato.
Un contenuto diverso interrompe la migrazione e conserva entrambe le versioni.

## 3. Interpretare l’esito e riprendere

| Codice di uscita | Significato | Azione |
| --- | --- | --- |
| `0` | Copia completata senza file locali mancanti | Controlla gli avvisi sugli utenti e verifica la destinazione |
| `2` | Copia completata con file locali mancanti | Cerca gli originali con gli ID segnalati, ripristinali in `data/` e ripeti il comando |
| `1` | Errore di configurazione, SQL, storage o verifica | Risolvi la causa prima del passaggio a v3 |

Per riprendere, lascia `MYSQL_DATABASE` sul database **sorgente** ed esegui di nuovo il comando `run` del punto 2.
La sola tabella di controllo, `v2_migration`, registra la sorgente e il completamento delle fasi SQL per consentire la ripresa.
Dopo il commit SQL lo script riprende dai riferimenti ancora locali e verifica gli upload eventualmente interrotti prima di aggiornare le righe.
In caso di errore file, il messaggio indica il record, l’operazione e i codici disponibili del filesystem o di Drive.
Per un limite temporaneo di richieste (HTTP 429 o motivo `rateLimitExceeded`), attendi prima di riprendere dal punto 2.
Per un conflitto su Drive verifica cartella, chiave e contenuti con l’operatore responsabile prima di spostare o sostituire un file.
Se un vincolo SQL rifiuta dati storici, individua la tabella dall’ultima riga `Copying` e risolvi l’incompatibilità su una copia di lavoro verificata di v2.
Se la destinazione preesiste senza un marcatore valido, lo script si ferma.
Conserva quel database e verifica la sua provenienza prima di riprovare.

## Rinominare la tabella degli iscritti in un database v3 esistente

Durante la manutenzione, ferma il portale e il cron e avvia il client MariaDB o MySQL dalla radice di questa revisione, selezionando il database v3 indicato da `MYSQL_DATABASE`.
Esegui `SOURCE Database/migration/rename-participant.sql` con l’account che gestisce viste e routine.
La migrazione rinomina `event_participant` in `participant` conservando righe e chiavi esterne, quindi aggiorna le viste e le routine che usano la tabella.
Se la rinomina è riuscita ma una definizione successiva fallisce, correggi l’errore e riprendi dalle istruzioni successive a `RENAME TABLE` prima di riattivare il portale aggiornato.

## Aggiungere gli inviti agli eventi a un database v3 esistente

Prima di aggiornare il portale, avvia il client MariaDB o MySQL dalla radice di questa revisione e seleziona il database v3 indicato da `MYSQL_DATABASE`.
Esegui `SOURCE Database/migration/event-invitations.sql` con l’account che gestisce le viste.
Da phpMyAdmin, dove `SOURCE` non è disponibile, esegui i due `ALTER TABLE` e poi il contenuto di `Database/views/14_event_invitation.sql`.
La migrazione aggiunge le colonne `edition.google_group` e `edition_event.invited_at` e le viste usate dagli inviti.
Il portale aggiornato richiede queste colonne, mentre la versione precedente le ignora.

## Aggiungere gli inviti alle partite a un database v3 esistente

Prima di aggiornare il portale, applica la migrazione degli inviti agli eventi se non lo hai già fatto.
Dalla radice di questa revisione, esegui `SOURCE Database/migration/match-invitations.sql` con l’account che gestisce le viste.
Da phpMyAdmin, dove `SOURCE` non è disponibile, esegui il `CREATE TABLE` e l’`INSERT`, poi il contenuto di `Database/views/15_match_invitation.sql`.
La migrazione aggiunge la tabella `match_invitation`, l’interruttore disattivato `match_invitations_enabled` e le viste usate dagli inviti.
Fuori da Docker, pianifica il cron ogni 30 minuti.
