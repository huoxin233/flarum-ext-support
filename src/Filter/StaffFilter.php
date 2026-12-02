<?php

namespace LinkRobins\Support\Filter;

use Flarum\Filter\FilterInterface;
use Flarum\Filter\FilterState;
use LinkRobins\Support\Access\SupportAbilities;

/**
 * Filters the core user list down to support staff (`filter[supportStaff]=1`).
 */
class StaffFilter implements FilterInterface
{
    public function getFilterKey(): string
    {
        return 'supportStaff';
    }

    /**
     * @param mixed $filterValue
     */
    public function filter(FilterState $filterState, $filterValue, bool $negate): void
    {
        if (! SupportAbilities::isStaff($filterState->getActor())) {
            return;
        }

        $raw = is_array($filterValue) ? reset($filterValue) : $filterValue;
        if (! in_array((string) $raw, ['1', 'true'], true)) {
            return;
        }

        if ($negate) {
            SupportAbilities::whereNotStaff($filterState->getQuery());

            return;
        }

        SupportAbilities::whereStaff($filterState->getQuery());
    }
}
