import SupportCategory from './models/SupportCategory';
import SupportTicket from './models/SupportTicket';
import SupportReply from './models/SupportReply';
import SupportEvent from './models/SupportEvent';
import SupportSavedReply from './models/SupportSavedReply';

export function registerModels(app: any): void {
  app.store.models['linkrobins-support-categories'] = SupportCategory;
  app.store.models['linkrobins-support-tickets'] = SupportTicket;
  app.store.models['linkrobins-support-replies'] = SupportReply;
  app.store.models['linkrobins-support-events'] = SupportEvent;
  app.store.models['linkrobins-support-saved-replies'] = SupportSavedReply;
}
