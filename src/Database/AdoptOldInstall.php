<?php

namespace LinkRobins\Support\Database;

final class AdoptOldInstall
{
    public const OLD_ID = 'linkrobins-support';

    /** Skip a migration that already ran under the old linkrobins/support package. */
    public static function guard(string $file, array $migration): array
    {
        $name = basename($file, '.php');
        $up = $migration['up'];
        $migration['up'] = function (\Illuminate\Database\Schema\Builder $schema) use ($up, $name) {
            $ran = $schema->getConnection()->table('migrations')
                ->where('extension', self::OLD_ID)->where('migration', $name)->exists();
            if (! $ran) {
                $up($schema);
            }
        };

        return $migration;
    }
}
