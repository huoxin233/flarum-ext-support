<?php

use Flarum\Api\Serializer\ForumSerializer;
use Flarum\Api\Serializer\UserSerializer;
use Flarum\Extend;
use Flarum\Settings\Event\Serializing;
use Flarum\User\Event\Saving as UserSaving;
use Flarum\User\Filter\UserFilterer;
use Flarum\User\User;
use LinkRobins\Support\Access;
use LinkRobins\Support\Api\Controller;
use LinkRobins\Support\Api\Serializer\SupportTicketSerializer;
use LinkRobins\Support\Console\CloseResolvedTicketsCommand;
use LinkRobins\Support\Console\HourlySchedule;
use LinkRobins\Support\Console\RemindAwaitingTicketsCommand;
use LinkRobins\Support\Event\TicketAssigned;
use LinkRobins\Support\Event\TicketDecided;
use LinkRobins\Support\Event\TicketStatusChanged;
use LinkRobins\Support\Exception\SupportApiException;
use LinkRobins\Support\Exception\SupportApiExceptionHandler;
use LinkRobins\Support\Extend as SupportExtend;
use LinkRobins\Support\Filter;
use LinkRobins\Support\Listener\NotifyTicketTypeDecision;
use LinkRobins\Support\Listener\NotifyTicketTypeStatusChange;
use LinkRobins\Support\Listener\RecordAssignmentTimeline;
use LinkRobins\Support\Listener\RecordStatusChangeTimeline;
use LinkRobins\Support\Listener\SaveUserAppealBan;
use LinkRobins\Support\Notification\AwaitingReplyReminderBlueprint;
use LinkRobins\Support\Notification\NewSupportReplyBlueprint;
use LinkRobins\Support\Notification\NewSupportTicketBlueprint;
use LinkRobins\Support\Notification\TicketAssignedBlueprint;
use LinkRobins\Support\Notification\TicketStatusChangedBlueprint;
use LinkRobins\Support\SupportCategory;
use LinkRobins\Support\SupportReply;
use LinkRobins\Support\SupportServiceProvider;
use LinkRobins\Support\SupportTicket;
use LinkRobins\Support\Throttler\TicketCreationThrottler;
use LinkRobins\Support\TicketType\AppealTicketType;
use LinkRobins\Support\TicketType\StandardTicketType;
use LinkRobins\Support\TicketType\TicketTypeManager;
use LinkRobins\Support\UserState;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__ . '/js/dist/forum.js')
        ->css(__DIR__ . '/less/forum.less')
        ->route('/support',                 'linkrobins-support.index')
        ->route('/support/new',             'linkrobins-support.compose')
        ->route('/support/status/{status}', 'linkrobins-support.filtered')
        ->route('/support/{id}',            'linkrobins-support.show'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__ . '/js/dist/admin.js')
        ->css(__DIR__ . '/less/admin.less'),

    new Extend\Locales(__DIR__ . '/locale'),

    (new Extend\Routes('api'))
        // Categories
        ->get('/linkrobins-support-categories',         'linkrobins-support-categories.index',  Controller\ListCategoriesController::class)
        ->get('/linkrobins-support-categories/{id}',    'linkrobins-support-categories.show',   Controller\ShowCategoryController::class)
        ->post('/linkrobins-support-categories',        'linkrobins-support-categories.create', Controller\CreateCategoryController::class)
        ->patch('/linkrobins-support-categories/{id}',  'linkrobins-support-categories.update', Controller\UpdateCategoryController::class)
        ->delete('/linkrobins-support-categories/{id}', 'linkrobins-support-categories.delete', Controller\DeleteCategoryController::class)

        // Tickets
        ->get('/linkrobins-support-tickets',            'linkrobins-support-tickets.index',  Controller\ListTicketsController::class)
        ->get('/linkrobins-support-tickets/{id}',       'linkrobins-support-tickets.show',   Controller\ShowTicketController::class)
        ->post('/linkrobins-support-tickets',           'linkrobins-support-tickets.create', Controller\CreateTicketController::class)
        ->patch('/linkrobins-support-tickets/{id}',     'linkrobins-support-tickets.update', Controller\UpdateTicketController::class)
        ->delete('/linkrobins-support-tickets/{id}',    'linkrobins-support-tickets.delete', Controller\DeleteTicketController::class)
        ->post('/linkrobins-support-tickets/{id}/read', 'linkrobins-support.tickets.read',   Controller\MarkTicketReadController::class)

        // Replies
        ->get('/linkrobins-support-replies',            'linkrobins-support-replies.index',  Controller\ListRepliesController::class)
        ->get('/linkrobins-support-replies/{id}',       'linkrobins-support-replies.show',   Controller\ShowReplyController::class)
        ->post('/linkrobins-support-replies',           'linkrobins-support-replies.create', Controller\CreateReplyController::class)
        ->patch('/linkrobins-support-replies/{id}',     'linkrobins-support-replies.update', Controller\UpdateReplyController::class)
        ->delete('/linkrobins-support-replies/{id}',    'linkrobins-support-replies.delete', Controller\DeleteReplyController::class)

        // Events
        ->get('/linkrobins-support-events',             'linkrobins-support-events.index', Controller\ListEventsController::class)
        ->get('/linkrobins-support-events/{id}',        'linkrobins-support-events.show',  Controller\ShowEventController::class)

        // Saved replies
        ->get('/linkrobins-support-saved-replies',         'linkrobins-support-saved-replies.index',  Controller\ListSavedRepliesController::class)
        ->get('/linkrobins-support-saved-replies/{id}',    'linkrobins-support-saved-replies.show',   Controller\ShowSavedReplyController::class)
        ->post('/linkrobins-support-saved-replies',        'linkrobins-support-saved-replies.create', Controller\CreateSavedReplyController::class)
        ->patch('/linkrobins-support-saved-replies/{id}',  'linkrobins-support-saved-replies.update', Controller\UpdateSavedReplyController::class)
        ->delete('/linkrobins-support-saved-replies/{id}', 'linkrobins-support-saved-replies.delete', Controller\DeleteSavedReplyController::class)

        // Auxiliary endpoints
        ->get('/linkrobins-support-staff',  'linkrobins-support.staff',      Controller\ListStaffController::class)
        ->get('/linkrobins-support-counts', 'linkrobins-support.counts',     Controller\TicketCountsController::class)
        ->get('/linkrobins-support-stats',  'linkrobins-support.stats-data', Controller\TicketStatsController::class),

    (new Extend\ErrorHandling())
        ->handler(SupportApiException::class, SupportApiExceptionHandler::class),

    (new Extend\Policy())
        ->modelPolicy(SupportTicket::class,   Access\SupportTicketPolicy::class)
        ->modelPolicy(SupportReply::class,    Access\SupportReplyPolicy::class)
        ->modelPolicy(SupportCategory::class, Access\SupportCategoryPolicy::class)
        ->globalPolicy(Access\GlobalPolicy::class),

    (new Extend\ServiceProvider())
        ->register(SupportServiceProvider::class),

    (new SupportExtend\TicketType())
        ->add(StandardTicketType::ID, StandardTicketType::class)
        ->add(AppealTicketType::ID, AppealTicketType::class),

    (new Extend\Filter(UserFilterer::class))
        ->addFilter(Filter\AppealBannedFilter::class)
        ->addFilter(Filter\StaffFilter::class),

    (new Extend\Notification())
        ->type(NewSupportReplyBlueprint::class,       SupportTicketSerializer::class, ['alert', 'email'])
        ->type(NewSupportTicketBlueprint::class,      SupportTicketSerializer::class, ['alert', 'email'])
        ->type(TicketStatusChangedBlueprint::class,   SupportTicketSerializer::class, ['alert'])
        ->type(TicketAssignedBlueprint::class,        SupportTicketSerializer::class, ['alert', 'email'])
        ->type(AwaitingReplyReminderBlueprint::class, SupportTicketSerializer::class, ['alert', 'email']),

    (new Extend\Console())
        ->command(CloseResolvedTicketsCommand::class)
        ->schedule(CloseResolvedTicketsCommand::class, HourlySchedule::class)
        ->command(RemindAwaitingTicketsCommand::class)
        ->schedule(RemindAwaitingTicketsCommand::class, HourlySchedule::class),

    (new Extend\View())
        ->namespace('linkrobins-support', __DIR__ . '/views'),

    (new Extend\ApiSerializer(UserSerializer::class))
        ->attributes(function (UserSerializer $serializer, User $user, array $attributes) {
            $actor = $serializer->getActor();
            if ($actor->isGuest()) {
                return $attributes;
            }
            if ($actor->hasPermission('lr-support.manage_appeal_bans') || (int) $actor->id === (int) $user->id) {
                $attributes['supportAppealBanned'] = (bool) $user->getAttribute('support_appeal_banned');
            }

            return $attributes;
        }),

    (new Extend\ApiSerializer(ForumSerializer::class))
        ->attributes(function (ForumSerializer $serializer, $model, array $attributes) {
            $actor = $serializer->getActor();
            $isGuest = $actor->isGuest();

            $attributes['canManageSupportAppealBans'] = ! $isGuest
                && $actor->hasPermission('lr-support.manage_appeal_bans');

            try {
                $attributes['canCreateSupportTicket'] = ! $isGuest && $actor->can('createTicket');
            } catch (\Throwable) {
                $attributes['canCreateSupportTicket'] = false;
            }

            try {
                $attributes['canHandleSupportTickets'] = ! $isGuest && $actor->can('handleTickets');
            } catch (\Throwable) {
                $attributes['canHandleSupportTickets'] = false;
            }

            try {
                $attributes['supportAppealBanned'] = ! $isGuest && (bool) $actor->getAttribute('support_appeal_banned');
            } catch (\Throwable) {
                $attributes['supportAppealBanned'] = false;
            }

            try {
                $attributes['supportSuspended'] = ! $isGuest && UserState::isSuspended($actor);
            } catch (\Throwable) {
                $attributes['supportSuspended'] = false;
            }

            try {
                /** @var TicketTypeManager $manager */
                $manager = resolve(TicketTypeManager::class);
                $types = [];
                foreach ($manager->all() as $id => $driver) {
                    $types[] = [
                        'id'              => $id,
                        'name'            => $driver->name(),
                        'isAppeal'        => $driver->isAppeal(),
                        'requiresMessage' => $driver->requiresMessage(),
                    ];
                }
                $attributes['supportTicketTypes'] = $types;
            } catch (\Throwable) {
                $attributes['supportTicketTypes'] = [];
            }

            return $attributes;
        }),

    (new Extend\Event())
        ->listen(Serializing::class, function (Serializing $event) {
            if (in_array($event->key, [
                'linkrobins-support.nav_in_sidebar',
                'linkrobins-support.nav_in_account_menu',
                'linkrobins-support.forum_nav_on_support_pages',
            ], true)) {
                $event->value = $event->value === '' || $event->value === '0' ? '0' : '1';
            }
        })
        ->listen(UserSaving::class, SaveUserAppealBan::class)
        ->listen(TicketStatusChanged::class, RecordStatusChangeTimeline::class)
        ->listen(TicketStatusChanged::class, NotifyTicketTypeStatusChange::class)
        ->listen(TicketAssigned::class, RecordAssignmentTimeline::class)
        ->listen(TicketDecided::class, NotifyTicketTypeDecision::class),

    (new Extend\Settings())
        ->default('linkrobins-support.nav_in_sidebar',             '1')
        ->default('linkrobins-support.nav_in_account_menu',        '1')
        ->default('linkrobins-support.forum_nav_on_support_pages', '0')
        ->serializeToForum('linkrobinsSupportNavInSidebar', 'linkrobins-support.nav_in_sidebar', fn ($value) => $value === null ? true : (bool) $value)
        ->serializeToForum('linkrobinsSupportNavInAccountMenu', 'linkrobins-support.nav_in_account_menu', fn ($value) => $value === null ? true : (bool) $value)
        ->serializeToForum('linkrobinsSupportForumNavOnSupportPages', 'linkrobins-support.forum_nav_on_support_pages', fn ($value) => (bool) $value)
        ->default('linkrobins-support.appeal_limit_per_window',    '3')
        ->default('linkrobins-support.appeal_window_days',         '30')
        ->default('linkrobins-support.appeal_max_concurrent_open', '1')
        ->default('linkrobins-support.general_limit_per_window',   '10')
        ->default('linkrobins-support.general_window_hours',       '24')
        ->default(CloseResolvedTicketsCommand::SETTING,            '7')
        ->default(RemindAwaitingTicketsCommand::SETTING,           '3'),

    (new Extend\ThrottleApi())
        ->set('linkrobinsSupportTicketTimeout', TicketCreationThrottler::class),
];
