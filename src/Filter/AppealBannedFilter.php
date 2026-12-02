<?php

namespace LinkRobins\Support\Filter;

use Flarum\Filter\FilterInterface;
use Flarum\Filter\FilterState;

/**
 * Filters the core user list by appeal-ban status (`filter[supportAppealBanned]=1`).
 */
class AppealBannedFilter implements FilterInterface
{
    public function getFilterKey(): string
    {
        return 'supportAppealBanned';
    }

    /**
     * @param mixed $filterValue
     */
    public function filter(FilterState $filterState, $filterValue, bool $negate): void
    {
        if (! $filterState->getActor()->hasPermission('lr-support.manage_appeal_bans')) {
            return;
        }

        $raw = is_array($filterValue) ? reset($filterValue) : $filterValue;
        $wanted = in_array((string) $raw, ['1', 'true'], true) ? 1 : 0;

        $filterState->getQuery()->whereIn('support_appeal_banned', [$wanted], 'and', $negate);
    }
}
