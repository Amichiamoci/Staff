<?php

require_once dirname(path: __DIR__) . '/config.php';

use Amichiamoci\Utils\{Security, Database};
use Amichiamoci\Models\{Person, User};

echo "Testing db connection..." . PHP_EOL;

if (!$connection) {
    echo "⚠️ Could not establish connection with the db" . PHP_EOL;
    exit(1);
}

echo "✅ Connection to host '$connection->host_info' successfull!" . PHP_EOL;

function rebuild_db(): void {
    $host =      Security::LoadEnvironmentOrFromFile(var: 'MYSQL_HOST', default: 'localhost');
    $port = (int)Security::LoadEnvironmentOrFromFile(var: 'MYSQL_PORT', default: '3306');
    $user =      Security::LoadEnvironmentOrFromFile(var: 'MYSQL_USER', default: 'amichiamoci');
    $pass =      Security::LoadEnvironmentOrFromFile(var: 'MYSQL_PASSWORD');
    $name =      Security::LoadEnvironmentOrFromFile(var: 'MYSQL_DATABASE');

    echo "Rebuilding db..." . PHP_EOL;

    $schema = Database::GetSchema();
    $init_file = tempnam(sys_get_temp_dir(), 'staff-schema-');
    if ($init_file === false || file_put_contents($init_file, $schema) !== strlen($schema)) {
        throw new RuntimeException('Cannot write the temporary database schema.');
    }

    $params = [
        '--database' => $name,
        '--host' => $host,
        '--port' => $port,
        '--user' => $user,
        # '--default-charset-set' => 'uf8mb4'
    ];
    if (!empty($pass)) {
        $params['--password'] = $pass;
    }
    $joined_params = implode(
        separator: ' ', 
        array: array_map(function(string $k, string $v): string {
            return "$k=$v";
        }, array_keys($params), array_values(array: $params))
    );
    unset($host, $port, $user, $pass, $name);
    
    $result = passthru("mariadb --skip-ssl $joined_params < " . escapeshellarg($init_file), $status);
    unlink($init_file);
    unset($joined_params);

    if ($result === false || $status !== 0) {
        echo "⚠️ Rebuild process failed!" . PHP_EOL;
        exit(1);
    }

    add_first_user();

    echo "✅ Rebuild process completed successfully." . PHP_EOL;
}

function add_first_user(): void {
    global $connection;

    $users = $connection->query('SELECT `id` FROM `user` LIMIT 1');
    if (!$users || $users->num_rows !== 0) {
        return;
    }

    // Saint Carlo Acutis is the protector of web developers.
    $email = 'carlo.acutis@demo.amichiamoci.it';
    $password = 'amichiamoci';
    $tax_code = 'CTSSCR95E03Z114X';
    $person_id = Person::FromFiscalCode($connection, $tax_code)?->Id;
    if ($person_id === null) {
        $connection->execute_query(
            'INSERT INTO `person` (`name`, `surname`, `birth_date`, `birth_place`, `email`, `tax_code`, `document_type`, `document`)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
            ['San Carlo', 'Acutis', '1995-05-03', 'Inghilterra (EE)', $email, $tax_code, ''],
        );
        $person_id = (int)$connection->insert_id;
    }

    $user = User::Create(
        connection: $connection,
        email: $email,
        password: $password,
        is_admin: true,
        person_id: $person_id,
        parish_id: 1,
    );
    if ($user === null) {
        echo "⚠️ Creation of initial administrator failed." . PHP_EOL;
        exit(1);
    }

    echo "Initial administrator created with id {$user->Id}." . PHP_EOL;
}

try {
    $res = $connection->query(query: "SELECT * FROM `user` LIMIT 1");
    if (!$res) {
        throw new \RuntimeException(message: 'Could not query the user table.');
    }
} catch (\Throwable) {
    echo "Problems found with the database: rebuilding process will start now..." . PHP_EOL;
    rebuild_db();
}
if (isset($res) && $res->num_rows === 0) {
    add_first_user();
}
