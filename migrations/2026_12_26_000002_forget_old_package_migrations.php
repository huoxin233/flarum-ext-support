<?php

use Illuminate\Database\Schema\Builder;

// AdoptOldInstall skips a migration that already ran under the old
// linkrobins-support id, so an upgraded forum keeps its tables. Purge only removes
// this package's own migration rows, so the old rows stayed behind: purging and
// enabling the extension again skipped every migration and left it with no
// tables. Once the old install is adopted, its rows have done their job.
//
// A forum that already went through that has the old rows but none of the
// tables. There, every migration the old rows stand for was skipped, so they
// are run now, in order.
return [
    'up' => function (Builder $schema) {
        $migrations = $schema->getConnection()->table('migrations');
        $skipped = $migrations->clone()->where('extension', 'linkrobins-support')->orderBy('migration')->pluck('migration')->all();
        $migrations->where('extension', 'linkrobins-support')->delete();

        if ($skipped && ! $schema->hasTable('linkrobins_support_tickets')) {
            foreach ($skipped as $name) {
                $file = __DIR__.'/'.$name.'.php';
                if (is_file($file)) {
                    (require $file)['up']($schema);
                }
            }
        }
    },
    'down' => function (Builder $schema) {
        // Nothing to restore: the old package's rows are not needed again.
    },
];
