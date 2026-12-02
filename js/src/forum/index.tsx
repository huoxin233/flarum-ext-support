import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import IndexPage from 'flarum/forum/components/IndexPage';
import NotificationGrid from 'flarum/forum/components/NotificationGrid';
import SessionDropdown from 'flarum/forum/components/SessionDropdown';
import UserControls from 'flarum/forum/utils/UserControls';
import LinkButton from 'flarum/common/components/LinkButton';
import Button from 'flarum/common/components/Button';

import {
  installSupportNotificationGrouping,
  NewSupportReplyNotification,
  NewSupportTicketNotification,
  TicketStatusChangedNotification,
  TicketAssignedNotification,
  AwaitingReminderNotification,
} from './components/notifications';
import { installComposerControls } from './utils/composer';
import { BASE_PATH, showNavInSidebar, showNavInAccountMenu, readForumAttribute, showError } from './utils/helpers';
import { clearTargetOnModalClose } from './utils/guestAction';
import { ticketTypes } from '../common/ticketTypes';
import { registerModels } from '../common/registerModels';
import SupportIndexPage from './components/SupportIndexPage';
import SupportComposePage from './components/SupportComposePage';
import SupportShowPage from './components/SupportShowPage';
import SupportStatsModal from './components/SupportStatsModal';

app.initializers.add('linkrobins-support', () => {
  app.support = { ticketTypes };
  registerModels(app);

  app.routes['linkrobins-support.index'] = { path: BASE_PATH, component: SupportIndexPage };
  app.routes['linkrobins-support.compose'] = { path: `${BASE_PATH}/new`, component: SupportComposePage };
  app.routes['linkrobins-support.filtered'] = { path: `${BASE_PATH}/status/:status`, component: SupportIndexPage };
  app.routes['linkrobins-support.show'] = { path: `${BASE_PATH}/:id`, component: SupportShowPage };

  app.notificationComponents.linkrobinsSupportNewReply = NewSupportReplyNotification;
  app.notificationComponents.linkrobinsSupportNewTicket = NewSupportTicketNotification;
  app.notificationComponents.linkrobinsSupportTicketStatusChanged = TicketStatusChangedNotification;
  app.notificationComponents.linkrobinsSupportTicketAssigned = TicketAssignedNotification;
  app.notificationComponents.linkrobinsSupportAwaitingReminder = AwaitingReminderNotification;

  installComposerControls();
  clearTargetOnModalClose();
  installSupportNotificationGrouping();

  extend(NotificationGrid.prototype, 'notificationTypes', (items: any) => {
    items.add('linkrobinsSupportNewReply', {
      name: 'linkrobinsSupportNewReply',
      icon: 'fas fa-life-ring',
      label: app.translator.trans('linkrobins-support.forum.settings.notify_new_reply_label'),
    });
    items.add('linkrobinsSupportNewTicket', {
      name: 'linkrobinsSupportNewTicket',
      icon: 'fas fa-ticket-alt',
      label: app.translator.trans('linkrobins-support.forum.settings.notify_new_ticket_label'),
    });
    items.add('linkrobinsSupportTicketStatusChanged', {
      name: 'linkrobinsSupportTicketStatusChanged',
      icon: 'fas fa-exchange-alt',
      label: app.translator.trans('linkrobins-support.forum.settings.notify_status_changed_label'),
    });
    items.add('linkrobinsSupportTicketAssigned', {
      name: 'linkrobinsSupportTicketAssigned',
      icon: 'fas fa-user-check',
      label: app.translator.trans('linkrobins-support.forum.settings.notify_assigned_label'),
    });
    items.add('linkrobinsSupportAwaitingReminder', {
      name: 'linkrobinsSupportAwaitingReminder',
      icon: 'fas fa-hourglass-half',
      label: app.translator.trans('linkrobins-support.forum.settings.notify_awaiting_reminder_label'),
    });
  });

  extend(UserControls, 'moderationControls', (items: any, user: any) => {
    if (!readForumAttribute('canManageSupportAppealBans')) return;
    if (!user || typeof user.attribute !== 'function') return;
    const banned = !!user.attribute('supportAppealBanned');
    items.add(
      'linkrobinsSupportAppealBan',
      <Button
        icon={banned ? 'fas fa-unlock' : 'fas fa-ban'}
        onclick={() => {
          user
            .save({ supportAppealBanned: !banned })
            .then(() => {
              m.redraw();
            })
            .catch(() => {
              showError(app.translator.trans('linkrobins-support.forum.user_controls.toggle_failed'));
            });
        }}
      >
        {banned
          ? app.translator.trans('linkrobins-support.forum.user_controls.allow_appeals')
          : app.translator.trans('linkrobins-support.forum.user_controls.disallow_appeals')}
      </Button>
    );
  });

  const supportLink = () => (
    <LinkButton href={app.route('linkrobins-support.index')} icon="fas fa-life-ring">
      {app.translator.trans('linkrobins-support.forum.nav')}
    </LinkButton>
  );

  extend(IndexPage.prototype, 'navItems', (items: any) => {
    if (!app.session || !app.session.user || !showNavInSidebar()) return;
    items.add('linkrobins-support', supportLink(), -11);
  });

  extend(SessionDropdown.prototype, 'items', (items: any) => {
    if (!app.session || !app.session.user || !showNavInAccountMenu()) return;
    items.add('linkrobins-support', supportLink(), 40);
  });

  extend(SessionDropdown.prototype, 'items', (items: any) => {
    if (!app.session || !app.session.user || !readForumAttribute('canHandleSupportTickets')) return;
    items.add(
      'linkrobins-support-stats',
      <Button icon="fas fa-chart-bar" onclick={() => app.modal.show(SupportStatsModal)}>
        {app.translator.trans('linkrobins-support.forum.stats.title')}
      </Button>,
      39
    );
  });
});
