<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$schema = file_get_contents($root . '/Database/db-schema.sql');
$diagram = file_get_contents($root . '/Database/schema.md');
$check = static function (bool $valid, string $message): void {
    if (!$valid) {
        throw new RuntimeException($message);
    }
};
preg_match_all('/CREATE TABLE(?: IF NOT EXISTS)? `(\w+)` \((.*?)\n\)/s', $schema, $tables, PREG_SET_ORDER);
preg_match_all('/^    (\w+) \{\n(.*?)^    \}/ms', $diagram, $entities, PREG_SET_ORDER);
$entities = array_column($entities, 2, 1);
$check(count($tables) === count($entities), 'The database diagram has missing or extra tables.');
$relationships = [];
$indexes = [];
foreach ($tables as [, $table, $definition]) {
    $check(isset($entities[$table]), "The diagram omits $table.");
    preg_match_all('/^\s*`(\w+)`\s+(\w+(?:\([^\n)]*\))?)([^\n]*)/m', $definition, $columns, PREG_SET_ORDER);
    preg_match_all('/^        (\S+) (\w+)([^\n]*)/m', $entities[$table], $attributes, PREG_SET_ORDER);
    $attributes = array_column($attributes, null, 2);
    $check(count($columns) === count($attributes), "The diagram has outdated columns in $table.");
    preg_match('/PRIMARY KEY \(([^)]+)\)/', $definition, $primary);
    $primary = $primary[1] ?? '';
    preg_match_all('/FOREIGN KEY \(([^)]+)\)\s+REFERENCES `(\w+)`\s*\(([^)]+)\)/', $definition, $foreign, PREG_SET_ORDER);
    $foreignColumns = implode(',', array_column($foreign, 1));
    foreach ($columns as [, $column, $type, $details]) {
        $check(isset($attributes[$column]), "The diagram omits $table.$column.");
        [, $diagramType, , $keys] = $attributes[$column];
        $check(strtolower($type) === $diagramType, "The diagram has an outdated type for $table.$column.");
        $isPrimary = str_contains($details, 'PRIMARY KEY') || str_contains($primary, "`$column`");
        $isForeign = str_contains($foreignColumns, "`$column`");
        $check(str_contains($keys, 'PK') === $isPrimary && str_contains($keys, 'FK') === $isForeign, "The diagram has outdated keys for $table.$column.");
    }
    foreach ($foreign as [, $columns, $parent]) {
        preg_match_all('/`(\w+)`/', $columns, $names);
        $relationships[] = $parent . '|' . $table . '|' . implode(',', $names[1]);
    }
    preg_match_all('/(UNIQUE )?KEY `(\w+)` \(([^)]+)\)/', $definition, $declaredIndexes, PREG_SET_ORDER);
    foreach ($declaredIndexes as [, $unique, $name, $columns]) {
        $indexes[] = "| `$table` | `$name` | $columns | " . ($unique === '' ? 'No' : 'Yes') . ' |';
    }
    preg_match_all('/^\s*`(\w+)`[^\n]*\bUNIQUE\b/m', $definition, $uniqueColumns);
    foreach ($uniqueColumns[1] as $column) {
        $indexes[] = "| `$table` | `$column` | `$column` | Yes |";
    }
}
preg_match_all('/^    (\w+) [|o]+--o[{|] (\w+) : "([^"]+)"$/m', $diagram, $edges, PREG_SET_ORDER);
$documented = array_map(static fn(array $edge): string => $edge[1] . '|' . $edge[2] . '|' . $edge[3], $edges);
sort($relationships);
sort($documented);
$check($relationships === $documented, 'The diagram has missing, extra, or outdated foreign-key relationships.');
$check(str_contains($schema, 'KEY `email_sent` (`sent`)') && str_contains($diagram, 'INDEX email_sent'), 'The diagram omits the email sent index.');
preg_match_all('/^\| `[^\n]+$/m', $diagram, $documentedIndexes);
sort($indexes);
sort($documentedIndexes[0]);
$check($indexes === $documentedIndexes[0], 'The diagram has outdated or missing declared indexes.');
echo "Database diagram checks passed.\n";
