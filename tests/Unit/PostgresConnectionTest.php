<?php

namespace Tests\Unit;

use App\Database\PostgresConnection;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use PDO;
use Tests\TestCase;

class PostgresConnectionTest extends TestCase
{
    public function test_prepare_bindings_converts_booleans_to_postgres_strings_without_touching_other_types(): void
    {
        $connection = new PostgresConnection(static fn () => null, 'postgres', '', ['driver' => 'pgsql']);

        $prepared = $connection->prepareBindings([
            true,
            false,
            1,
            0,
            'hello',
            null,
            new DateTimeImmutable('2026-12-11 10:20:30'),
        ]);

        $this->assertSame([
            'true',
            'false',
            1,
            0,
            'hello',
            null,
            '2026-12-11 10:20:30',
        ], $prepared);
    }

    public function test_bind_values_binds_prepared_booleans_as_strings_and_integers_as_ints(): void
    {
        $connection = new PostgresConnection(static fn () => null, 'postgres', '', ['driver' => 'pgsql']);

        $statement = new class
        {
            /** @var list<array{0: int|string, 1: mixed, 2: int}> */
            public array $bound = [];

            public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
            {
                $this->bound[] = [$param, $value, $type];

                return true;
            }
        };

        $prepared = $connection->prepareBindings([true, false, 42, 'text']);
        $connection->bindValues($statement, $prepared);

        $this->assertSame([
            [1, 'true', PDO::PARAM_STR],
            [2, 'false', PDO::PARAM_STR],
            [3, 42, PDO::PARAM_INT],
            [4, 'text', PDO::PARAM_STR],
        ], $statement->bound);
    }

    public function test_pgsql_connection_resolver_returns_custom_postgres_connection(): void
    {
        $resolver = Connection::getResolver('pgsql');

        $this->assertTrue(is_callable($resolver));

        $resolved = $resolver(static fn () => null, 'postgres', '', ['driver' => 'pgsql']);

        $this->assertInstanceOf(PostgresConnection::class, $resolved);
    }
}
