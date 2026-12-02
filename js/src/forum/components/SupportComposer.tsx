import app from 'flarum/forum/app';
import ComposerBody from 'flarum/forum/components/ComposerBody';
import type { ComponentAttrs } from 'flarum/common/Component';
import extractText from 'flarum/common/utils/extractText';
import type Mithril from 'mithril';

export interface ISupportComposerHeaderItem {
  name?: string;
  content: Mithril.Children;
  priority?: number;
}

export interface ISupportComposerAttrs extends ComponentAttrs {
  composer?: any;
  originalContent?: string;
  submitLabel?: any;
  placeholder?: string;
  user?: any;
  confirmExit?: string;
  disabled?: boolean;
  className?: string;
  supportContext?: string;
  canPostInternal?: boolean;
  onSupportSubmit?: (content: string, body: SupportComposer) => void;
  supportHeaderItems?: (body: SupportComposer) => (ISupportComposerHeaderItem | null | undefined)[];
}

/**
 * Custom ComposerBody component for LinkRobins Support tickets and replies.
 * Subclasses Flarum's native ComposerBody and runs within the docked composer.
 */
export default class SupportComposer extends ComposerBody {
  static focusOnSelector = () => '.TextEditor-editor';

  isInternal = false;
  private _lastSupportContext?: string;

  static initAttrs(attrs: ISupportComposerAttrs) {
    super.initAttrs(attrs);
    attrs.className = attrs.className || 'LinkRobinsSupport-composer';
  }

  oninit(vnode: any) {
    super.oninit(vnode);
    this.isInternal = false;
    this._lastSupportContext = vnode.attrs.supportContext;
    this._syncComposerRef();
  }

  onbeforeupdate(vnode: any) {
    const result = super.onbeforeupdate(vnode);
    if (vnode.attrs.supportContext !== this._lastSupportContext || !vnode.attrs.canPostInternal) {
      this.isInternal = false;
      this._lastSupportContext = vnode.attrs.supportContext;
    }
    this._syncComposerRef();
    return result;
  }

  onupdate(vnode: any) {
    super.onupdate(vnode);
    const attrs = (this as any).attrs as ISupportComposerAttrs;
    const placeholder =
      attrs.canPostInternal && this.isInternal
        ? extractText(app.translator.trans('linkrobins-support.forum.reply.internal_placeholder'))
        : attrs.placeholder;
    ((this as any).element as Element | undefined)?.querySelector('.TextEditor-editor')?.setAttribute('placeholder', placeholder || '');
  }

  onremove(vnode: any) {
    super.onremove(vnode);
    const composer = (this as any).composer;
    if (composer && composer._supportComposer === this) {
      composer._supportComposer = null;
    }
  }

  private _syncComposerRef() {
    const composer = (this as any).composer;
    if (!composer) return;
    const attrs = (this as any).attrs as ISupportComposerAttrs;
    if (attrs.canPostInternal) {
      composer._supportComposer = this;
    } else if (composer._supportComposer === this) {
      composer._supportComposer = null;
    }
  }

  headerItems() {
    const items = super.headerItems();
    const attrs = (this as any).attrs as ISupportComposerAttrs;
    const defs = typeof attrs.supportHeaderItems === 'function' ? attrs.supportHeaderItems(this) : null;
    if (defs && defs.length) {
      defs.forEach((d: ISupportComposerHeaderItem | null | undefined, i: number) => {
        if (d == null) return;
        items.add(d.name || 'support-header-' + i, d.content, d.priority || 0);
      });
    }
    return items;
  }

  onsubmit() {
    const composer = (this as any).composer;
    const attrs = (this as any).attrs as ISupportComposerAttrs;
    const content = composer.fields.content();
    if (typeof attrs.onSupportSubmit === 'function') {
      attrs.onSupportSubmit(content, this);
    }
  }
}
