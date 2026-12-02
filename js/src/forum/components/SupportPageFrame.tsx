import Component from 'flarum/common/Component';
import SupportIndexSidebar from './SupportIndexSidebar';

export interface ISupportPageFrameAttrs {
  className?: string;
  activeFilter?: string | null;
}

/**
 * Standard Flarum 1.x two-column index layout (.IndexPage > .container > .sideNavContainer).
 */
export default class SupportPageFrame extends Component<ISupportPageFrameAttrs> {
  view(vnode: any) {
    const className = this.attrs.className || 'IndexPage LinkRobinsSupport-page';
    const activeFilter = Object.prototype.hasOwnProperty.call(this.attrs, 'activeFilter') ? this.attrs.activeFilter : null;

    return (
      <div className={className}>
        <div className="container">
          <div className="sideNavContainer">
            <SupportIndexSidebar className="LinkRobinsSupport-sidebar" activeFilter={activeFilter} />
            <div className="IndexPage-results sideNavOffset">{vnode.children}</div>
          </div>
        </div>
      </div>
    );
  }
}
