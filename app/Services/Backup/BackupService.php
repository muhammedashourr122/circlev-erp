<?php

namespace App\Services\Backup;

use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Driver-independent logical backup: every table is dumped as NDJSON, gzip-compressed and
 * encrypted with libsodium secretstream (tamper and truncation are detected). Works the same on
 * PostgreSQL and SQLite, so a backup can also move the data from one to the other.
 *
 * File layout: "SHOPBAK1\n" | salt(16) | stream header(24) | repeated [len(4, big endian) | chunk]
 * The last chunk carries TAG_FINAL.
 */
class BackupService
{
    private const MAGIC = "SHOPBAK1\n";

    private const CHUNK = 65536;

    /** @return array{path:string,size:int,sha256:string,tables:array<string,int>} */
    public function create(string $directory): array
    {
        $key = $this->passphrase();

        if (! is_dir($directory) && ! @mkdir($directory, 0770, true) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create backup directory: $directory");
        }

        $name = 'shop-'.now()->format('Ymd-His').'.shopbak';
        $final = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.$name;
        $partial = $final.'.partial';
        $gz = tempnam(sys_get_temp_dir(), 'shopbak');

        try {
            $counts = $this->dumpToGzip($gz);
            $this->encrypt($gz, $partial, $key);
            rename($partial, $final);
        } finally {
            @unlink($gz);
            @unlink($partial);
        }

        return ['path' => $final, 'size' => filesize($final), 'sha256' => hash_file('sha256', $final), 'tables' => $counts];
    }

    /**
     * Decrypts and parses a backup without touching the database.
     *
     * @return array{manifest:array,counts:array<string,int>}
     */
    public function verify(string $file): array
    {
        $result = null;
        $this->readBackup($file, function (array $line) use (&$result) {
            // consume only; readBackup validates structure and counts
        }, $result);

        return $result;
    }

    /** Restores into an empty, fully migrated database. */
    public function restore(string $file): array
    {
        $tables = $this->backedUpTables();
        foreach ($tables as $t) {
            if (DB::table($t)->exists()) {
                throw new RuntimeException("Restore needs an empty database; table '$t' already has rows. Create a fresh database, run migrations, then restore.");
            }
        }

        $result = null;
        DB::transaction(function () use ($file, &$result) {
            $buffer = [];
            $current = null;
            $flush = function () use (&$buffer, &$current) {
                if ($buffer !== [] && $current !== null) {
                    foreach (array_chunk($buffer, 200) as $part) {
                        DB::table($current)->insert($part);
                    }
                }
                $buffer = [];
            };

            $this->readBackup($file, function (array $line) use (&$buffer, &$current, $flush) {
                if (! isset($line['t'])) {
                    return;
                }
                if ($line['t'] !== $current) {
                    $flush();
                    $current = $line['t'];
                }
                $buffer[] = $line['r'];
            }, $result);
            $flush();

            if (DB::getDriverName() === 'pgsql') {
                foreach ($result['counts'] as $table => $n) {
                    if ($n > 0 && Schema::hasColumn($table, 'id')) {
                        DB::statement("SELECT setval(pg_get_serial_sequence('\"$table\"', 'id'), (SELECT MAX(id) FROM \"$table\"))");
                    }
                }
            }

            foreach ($result['counts'] as $table => $n) {
                $actual = DB::table($table)->count();
                if ($actual !== $n) {
                    throw new RuntimeException("Row count mismatch in '$table': backup has $n, restored $actual.");
                }
            }
        });

        Audit::record('backup.restored', ['type' => 'Backup', 'id' => basename($file)], null, null, ['tables' => $result['counts']]);

        return $result;
    }

    /** @return list<string> tables in dependency order (parents first) */
    public function backedUpTables(): array
    {
        $exclude = config('shop.backup.exclude');
        $names = [];
        foreach (Schema::getTables() as $t) {
            if (($t['schema'] ?? null) === null || in_array($t['schema'], ['public', 'main'], true)) {
                $names[] = $t['name'];
            }
        }
        $all = array_values(array_filter($names, fn ($t) => ! in_array($t, $exclude, true) && ! str_starts_with($t, 'sqlite_')));
        sort($all);

        $deps = [];
        foreach ($all as $t) {
            $deps[$t] = [];
            foreach (Schema::getForeignKeys($t) as $fk) {
                $parent = $fk['foreign_table'];
                if ($parent !== $t && in_array($parent, $all, true)) {
                    $deps[$t][] = $parent;
                }
            }
        }

        $ordered = [];
        $visit = function (string $t) use (&$visit, &$ordered, $deps, &$stack) {
            if (isset($ordered[$t])) {
                return;
            }
            if (isset($stack[$t])) {
                throw new RuntimeException("Circular foreign keys around '$t'.");
            }
            $stack[$t] = true;
            foreach ($deps[$t] as $p) {
                $visit($p);
            }
            unset($stack[$t]);
            $ordered[$t] = true;
        };
        $stack = [];
        foreach ($all as $t) {
            $visit($t);
        }

        return array_keys($ordered);
    }

    private function passphrase(): string
    {
        $key = (string) config('shop.backup.key');
        if (mb_strlen($key) < 12) {
            throw new RuntimeException('BACKUP_KEY is missing or too short (min 12 characters). Set it in .env and keep a copy of it away from the laptop.');
        }

        return $key;
    }

    /** @return array<string,int> */
    private function dumpToGzip(string $gzPath): array
    {
        $out = gzopen($gzPath, 'wb6');
        if ($out === false) {
            throw new RuntimeException('Cannot write temporary file.');
        }

        $tables = $this->backedUpTables();
        $counts = [];

        $write = fn (array $row) => gzwrite($out, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)."\n");

        // One consistent snapshot for all tables.
        DB::transaction(function () use ($tables, &$counts, $write) {
            if (DB::getDriverName() === 'pgsql' && DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            }

            $write([
                'manifest' => [
                    'version' => 1,
                    'created_at' => now()->toIso8601String(),
                    'driver' => DB::getDriverName(),
                    'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
                    'tables' => $tables,
                ],
            ]);

            foreach ($tables as $table) {
                $counts[$table] = 0;
                foreach (DB::table($table)->cursor() as $row) {
                    $row = (array) $row;
                    foreach ($row as $col => $value) {
                        if (is_resource($value)) {
                            throw new RuntimeException("Binary column $table.$col is not supported by the backup format.");
                        }
                    }
                    $write(['t' => $table, 'r' => $row]);
                    $counts[$table]++;
                }
            }

            $write(['end' => $counts]);
        });

        gzclose($out);

        return $counts;
    }

    private function encrypt(string $gzPath, string $destination, string $passphrase): void
    {
        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key = $this->deriveKey($passphrase, $salt);
        [$state, $header] = $this->initPush($key);

        $in = fopen($gzPath, 'rb');
        $out = fopen($destination, 'wb');
        fwrite($out, self::MAGIC.$salt.$header);

        $chunk = fread($in, self::CHUNK);
        while (true) {
            $next = fread($in, self::CHUNK);
            $final = $next === '' || $next === false;
            $cipher = sodium_crypto_secretstream_xchacha20poly1305_push(
                $state,
                (string) $chunk,
                '',
                $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE
            );
            fwrite($out, pack('N', strlen($cipher)).$cipher);
            if ($final) {
                break;
            }
            $chunk = $next;
        }

        fclose($in);
        fflush($out);
        fclose($out);
        sodium_memzero($key);
    }

    /** @param  callable(array):void  $onLine */
    private function readBackup(string $file, callable $onLine, ?array &$result): void
    {
        $in = @fopen($file, 'rb');
        if ($in === false) {
            throw new RuntimeException("Cannot open backup: $file");
        }

        if (fread($in, strlen(self::MAGIC)) !== self::MAGIC) {
            throw new RuntimeException('Not a shop backup file.');
        }
        $salt = fread($in, SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);

        $key = $this->deriveKey($this->passphrase(), (string) $salt);
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull((string) $header, $key);

        $gz = tempnam(sys_get_temp_dir(), 'shopbak');
        $tmp = fopen($gz, 'wb');
        $sawFinal = false;

        try {
            while (! feof($in)) {
                $len = fread($in, 4);
                if ($len === '' || $len === false) {
                    break;
                }
                if (strlen($len) !== 4) {
                    throw new RuntimeException('Backup is truncated.');
                }
                $size = unpack('N', $len)[1];
                $cipher = fread($in, $size);
                if (strlen((string) $cipher) !== $size) {
                    throw new RuntimeException('Backup is truncated.');
                }
                $plain = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher);
                if ($plain === false) {
                    throw new RuntimeException('Wrong key or the backup file is damaged.');
                }
                fwrite($tmp, $plain[0]);
                if ($plain[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    $sawFinal = true;
                    break;
                }
            }
            fclose($tmp);
            fclose($in);
            sodium_memzero($key);

            if (! $sawFinal) {
                throw new RuntimeException('Backup is truncated (no end marker).');
            }

            $this->parse($gz, $onLine, $result);
        } finally {
            @unlink($gz);
        }
    }

    private function parse(string $gzPath, callable $onLine, ?array &$result): void
    {
        $gz = gzopen($gzPath, 'rb');
        $manifest = null;
        $seen = [];
        $end = null;

        while (($raw = gzgets($gz)) !== false) {
            $line = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (isset($line['manifest'])) {
                $manifest = $line['manifest'];
                $current = DB::table('migrations')->orderBy('id')->pluck('migration')->all();
                if ($manifest['migrations'] !== $current) {
                    throw new RuntimeException('The backup was made with a different set of migrations. Run the same app version (migrate to the same state) before restoring.');
                }

                continue;
            }
            if (isset($line['end'])) {
                $end = $line['end'];

                continue;
            }
            $seen[$line['t']] = ($seen[$line['t']] ?? 0) + 1;
            $onLine($line);
        }
        gzclose($gz);

        if ($manifest === null || $end === null) {
            throw new RuntimeException('Backup is incomplete.');
        }
        foreach ($end as $table => $n) {
            if (($seen[$table] ?? 0) !== $n) {
                throw new RuntimeException("Row count mismatch in '$table' inside the backup file.");
            }
        }

        $result = ['manifest' => $manifest, 'counts' => $end];
    }

    private function deriveKey(string $passphrase, string $salt): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES,
            $passphrase,
            $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE
        );
    }

    /** @return array{0:string,1:string} */
    private function initPush(string $key): array
    {
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);

        return [$state, $header];
    }
}
