<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class MySqlPreparedStatementConfigurationTest extends TestCase
{
    public function test_mysql_prepared_statement_mode_matches_environment(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('Requires the PDO MySQL extension.');
        }

        $expected = filter_var(env('DB_EMULATE_PREPARES', false), FILTER_VALIDATE_BOOLEAN);

        $this->assertSame(
            $expected,
            config('database.connections.mysql.options')[PDO::ATTR_EMULATE_PREPARES]
        );

        if (config('database.default') === 'mysql') {
            $this->assertSame(
                (int) $expected,
                (int) DB::connection()->getPdo()->getAttribute(PDO::ATTR_EMULATE_PREPARES)
            );
        }
    }
}
