{{-- Elwafa admin look, from the "Admin: Dashboard" board of the design canvas: deep green sidebar, cool grey canvas, gold badges. --}}
<style>
    .elwafa-brand { display: flex; align-items: center; gap: 10px; }
    .elwafa-brand-mark { display: flex; width: 36px; height: 36px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 10px; background: #0E5A4D; }
    .elwafa-brand-mark svg { width: 20px; height: 20px; }
    .elwafa-brand-text { display: flex; flex-direction: column; line-height: 1.2; }
    .elwafa-brand-name { font-size: 16px; font-weight: 800; color: #FFFFFF; white-space: nowrap; }
    .elwafa-brand-tagline { font-size: 12px; color: #9FC4BA; white-space: nowrap; }

    .fi-body { background-color: #F3F5F4; color: #16211F; }

    .fi-body .fi-sidebar { background-color: #0A3F37; }
    .fi-body .fi-sidebar .fi-sidebar-header { background-color: #0A3F37; box-shadow: none; justify-content: flex-start; padding-inline: 20px; }
    .fi-body .fi-sidebar .fi-sidebar-nav { padding-inline: 14px; padding-block: 20px; row-gap: 20px; }
    .fi-body .fi-sidebar .fi-sidebar-group-label { color: #9FC4BA; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; }
    .fi-body .fi-sidebar .fi-sidebar-group-btn .fi-icon,
    .fi-body .fi-sidebar .fi-icon-btn { color: #9FC4BA; }
    .fi-body .fi-sidebar .fi-sidebar-item-btn { border-radius: 10px; padding: 11px 14px; }
    .fi-body .fi-sidebar .fi-sidebar-item-label { color: #CFE3DD; font-weight: 600; }
    .fi-body .fi-sidebar .fi-sidebar-item-btn > .fi-icon { color: #CFE3DD; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover { background-color: rgb(255 255 255 / 0.08); }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover > .fi-sidebar-item-label { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background-color: rgb(255 255 255 / 0.12); }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label,
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-sidebar-item-grouped-border-part { background-color: rgb(207 227 221 / 0.3); }
    .fi-body .fi-sidebar .fi-badge { background-color: #F2C76B; color: #3A2800; font-weight: 800; box-shadow: none; }
    .fi-body .fi-sidebar .fi-sidebar-footer { border-color: rgb(255 255 255 / 0.1); }
    .fi-body .fi-sidebar .fi-user-menu-trigger, .fi-body .fi-sidebar .fi-user-menu-trigger * { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-user-menu-trigger:hover { background-color: rgb(255 255 255 / 0.08); }
    .fi-body .fi-sidebar .fi-global-search-field .fi-input-wrp { background-color: rgb(255 255 255 / 0.08); box-shadow: none; }
    .fi-body .fi-sidebar .fi-global-search-field input { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-global-search-field input::placeholder { color: #9FC4BA; }

    .fi-body .fi-header-heading { font-size: 26px; font-weight: 800; }
    .fi-body .fi-section,
    .fi-body .fi-wi-stats-overview-stat,
    .fi-body .fi-ta-ctn { border-radius: 16px; box-shadow: none; border: 1px solid #E3E8E5; }
    .fi-body .fi-wi-stats-overview-stat-value { font-size: 30px; font-weight: 800; }
    .fi-body .fi-wi-stats-overview-stat.elwafa-stat-attention { border-color: #F2DDA8; }
    .fi-body .fi-wi-stats-overview-stat.elwafa-stat-attention .fi-wi-stats-overview-stat-value { color: #8A3B00; }
</style>
<style>
    .elwafa-departures { display: grid; gap: 18px 32px; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); }
    .elwafa-departure { display: block; border-radius: 10px; }
    .elwafa-departure:hover .elwafa-departure-name { color: #0E5A4D; }
    .elwafa-departure-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
    .elwafa-departure-name { font-size: 14px; font-weight: 700; color: #16211F; }
    .elwafa-departure-detail { font-size: 12.5px; color: #56635F; margin-top: 2px; }
    .elwafa-departure-count { font-size: 13px; font-weight: 700; color: #16211F; white-space: nowrap; }
    .elwafa-progress { height: 8px; border-radius: 999px; background: #EEF2F0; overflow: hidden; }
    .elwafa-progress-bar { height: 100%; border-radius: 999px; background: #0E5A4D; }
    .elwafa-progress-bar.is-full { background: #F2C76B; }
</style>
