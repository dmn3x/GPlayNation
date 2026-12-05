<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class Sql
{
    /**
     * Return the case-insensitive LIKE operator for the active database driver.
     */
    public static function likeOperator(?ConnectionInterface $connection = null): string
    {
        $connection ??= DB::connection();
        $driver = $connection instanceof Connection ? $connection->getDriverName() : 'sqlite';

        return $driver === 'pgsql' ? 'ilike' : 'like';
    }

    /**
     * Escape wildcard characters using '!' so user input is matched literally.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    /**
     * Add a portable case-insensitive substring filter (`%needle%`) across SQLite, MySQL, and PostgreSQL.
     *
     * @template TQuery of EloquentBuilder|QueryBuilder|Relation
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function whereContains(
        EloquentBuilder|QueryBuilder|Relation $query,
        string $column,
        string $needle,
        string $boolean = 'and',
    ): EloquentBuilder|QueryBuilder|Relation {
        $connection = $query->getConnection();
        $operator = self::likeOperator($connection);
        $wrapped = $connection instanceof Connection
            ? $connection->getQueryGrammar()->wrap($column)
            : $column;
        $pattern = '%'.self::escapeLike($needle).'%';

        $query->whereRaw("{$wrapped} {$operator} ? ESCAPE '!'", [$pattern], $boolean);

        return $query;
    }

    /**
     * Add an OR portable case-insensitive substring filter (`%needle%`).
     *
     * @template TQuery of EloquentBuilder|QueryBuilder|Relation
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function orWhereContains(
        EloquentBuilder|QueryBuilder|Relation $query,
        string $column,
        string $needle,
    ): EloquentBuilder|QueryBuilder|Relation {
        return self::whereContains($query, $column, $needle, 'or');
    }

    /**
     * Return a portable SQL expression extracting YYYY-MM-DD from a date/datetime column.
     */
    public static function dateExpression(string $column, ?ConnectionInterface $connection = null): string
    {
        $connection ??= DB::connection();
        $wrapped = $connection instanceof Connection
            ? $connection->getQueryGrammar()->wrap($column)
            : $column;
        $driver = $connection instanceof Connection ? $connection->getDriverName() : 'sqlite';

        return match ($driver) {
            'sqlsrv' => "CAST({$wrapped} AS DATE)",
            default => "date({$wrapped})",
        };
    }
}
