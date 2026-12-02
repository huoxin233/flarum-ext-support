import app from 'flarum/admin/app';

// --- Category CRUD via the store ----------------------------------------

export function loadCategoriesList(): Promise<any> {
  // defaultAssignee and defaultAssignedGroup are not server-side default includes
  // (the forum's public category list has no business carrying them), so the
  // admin page asks for them.
  return app.store.find('linkrobins-support-categories', {
    sort: 'position',
    page: { limit: 100 },
    include: 'defaultAssignee,defaultAssignedGroup',
  });
}

export function saveCategory(category: any, attrs: Record<string, any>): Promise<any> {
  // Build the JSON:API payload manually instead of calling Model.save(), because
  // Flarum 1.x's Model.getIdentifier() throws `'id' in null` on `{ data: null }`
  // and `Model.save()` skips raw `null` relationship values.
  const attributes: Record<string, any> = Object.assign({}, attrs);
  const rawRels = attributes.relationships || {};
  delete attributes.relationships;

  const relationships: Record<string, any> = {};
  const cleared: Record<string, { data: null }> = {};

  Object.keys(rawRels).forEach((key) => {
    const val = rawRels[key];
    if (val === undefined || val === null) return;

    if (val && typeof val === 'object' && 'data' in val && val.data && 'id' in val.data && 'type' in val.data) {
      relationships[key] = { data: { type: val.data.type, id: String(val.data.id) } };
    } else if (val && typeof val === 'object' && 'data' in val) {
      relationships[key] = { data: val.data };
      if (val.data === null) {
        cleared[key] = { data: null };
      }
    }
  });

  const isUpdate = !!(category && category.exists);
  const data: Record<string, any> = {
    type: 'linkrobins-support-categories',
    attributes,
  };
  if (isUpdate) {
    data.id = String(category.id());
  }
  if (Object.keys(relationships).length) {
    data.relationships = relationships;
  }

  return app
    .request({
      method: isUpdate ? 'PATCH' : 'POST',
      url:
        app.forum.attribute('apiUrl') +
        '/linkrobins-support-categories' +
        (isUpdate ? '/' + data.id : '') +
        '?include=defaultAssignee,defaultAssignedGroup',
      body: { data },
    })
    .then((payload: any) => {
      const saved = app.store.pushPayload(payload);
      if (saved && Object.keys(cleared).length && typeof saved.pushData === 'function') {
        saved.pushData({ relationships: cleared as any });
      }
      return saved;
    });
}

export function deleteCategory(category: any): Promise<any> {
  return category.delete();
}

/**
 * Everyone who can be a category's default assignee: administrators plus
 * anyone holding `lr-support.handle_tickets`. `filter[supportStaff]`
 * is served by the extension's StaffFilter on the core user list, and is
 * itself staff-gated.
 */
export function loadStaffUsers(): Promise<any> {
  return app.store.find('users', { filter: { supportStaff: '1' }, page: { limit: 100 }, sort: 'username' });
}
