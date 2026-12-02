import app from 'flarum/admin/app';
import { ticketTypes } from '../common/ticketTypes';
import { registerModels } from '../common/registerModels';
import SupportAdminPage from './components/SupportAdminPage';

app.initializers.add('linkrobins-support', () => {
  app.support = { ticketTypes };
  registerModels(app);

  app.extensionData
    .for('linkrobins-support')
    .registerPage(SupportAdminPage)
    .registerPermission(
      {
        permission: 'lr-support.handle_tickets',
        icon: 'fas fa-life-ring',
        label: app.translator.trans('linkrobins-support.admin.permissions.handle_tickets'),
      },
      'moderate',
      95
    )
    .registerPermission(
      {
        permission: 'lr-support.manage_appeal_bans',
        icon: 'fas fa-ban',
        label: app.translator.trans('linkrobins-support.admin.permissions.manage_appeal_bans'),
      },
      'moderate',
      94
    )
    .registerPermission(
      {
        permission: 'lr-support.force_delete_tickets',
        icon: 'fas fa-trash',
        label: app.translator.trans('linkrobins-support.admin.permissions.force_delete_tickets'),
      },
      'moderate',
      93
    );
});
