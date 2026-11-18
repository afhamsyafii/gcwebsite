<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

final class MariaDbLockObserver
{
    public static function waitFor(int $connectionId): void
    {
        if ($connectionId < 1 || ! str_contains(DB::selectOne('SELECT VERSION() AS v')->v, 'MariaDB')) {
            throw new ConcurrencyFailure('Observed lock waits require MariaDB and a valid waiter connection');
        }
        $deadline = microtime(true) + 10;
        do {
            // MariaDB caches these metadata tables. Re-reading every 10ms can
            // keep a pre-wait snapshot stale. Leave a quiet refresh interval;
            // never release the first transaction merely because time elapsed.
            usleep(250000);
            $wait = DB::selectOne('SELECT w.requesting_trx_id, w.blocking_trx_id FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX t ON t.trx_id = w.requesting_trx_id JOIN information_schema.INNODB_LOCKS l ON l.lock_id = w.requested_lock_id WHERE t.trx_mysql_thread_id = ? AND l.lock_table = ?', [$connectionId, '`'.DB::connection()->getDatabaseName().'`.`rbac_state`']);
            if ($wait) {
                echo 'LOCK_WAIT '.json_encode(['connection' => $connectionId, 'requesting_transaction' => $wait->requesting_trx_id, 'blocking_transaction' => $wait->blocking_trx_id])."\n";

                return;
            }
        } while (microtime(true) < $deadline);
        throw new ConcurrencyFailure('No actual InnoDB row lock wait observed before the deadline');
    }
}
