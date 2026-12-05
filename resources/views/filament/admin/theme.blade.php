{{-- Elwafa admin look, matching the public site and the El Wafa poster: navy gradient sidebar with a faint star lattice, orange accents. --}}
<style>
    .elwafa-brand { display: flex; align-items: center; gap: 8px; }
    .elwafa-brand-logo { display: flex; align-items: center; height: 44px; padding: 4px 10px; border-radius: 12px; background: #FFFFFF; box-shadow: 0 6px 16px rgb(3 14 38 / 0.25); }
    .elwafa-brand-logo img { height: 36px; width: auto; }
    .elwafa-brand-tag { border-radius: 999px; padding: 3px 9px; font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #FFFFFF; background: linear-gradient(90deg, #FFA03A, #E06A0A); }

    .fi-body { background-color: #F3F5F9; color: #121A2B; }

    .booking-table-pinned-cell {
        position: sticky;
        background-color: #FFFFFF;
    }
    .fi-ta-cell.booking-table-pinned-cell { z-index: 20; }
    .fi-ta-header-cell.booking-table-pinned-cell { z-index: 30; }
    .booking-table-pinned-code { inset-inline-start: 0; }
    @media (min-width: 640px) {
        .fi-ta-table:has(.booking-table-pinned-code) .fi-ta-selection-cell {
            position: sticky;
            inset-inline-start: 0;
            z-index: 20;
            box-sizing: border-box;
            width: 3.25rem;
            min-width: 3.25rem;
            background-color: #FFFFFF;
        }
        .fi-ta-table:has(.booking-table-pinned-code) thead .fi-ta-selection-cell { z-index: 30; }
        .dark .fi-ta-table:has(.booking-table-pinned-code) .fi-ta-selection-cell { background-color: #111827; }
        .fi-ta-table:has(.fi-ta-selection-cell) .booking-table-pinned-code { inset-inline-start: 3.25rem; }
    }
    .dark .booking-table-pinned-cell { background-color: #111827; }

    .fi-body .fi-sidebar {
        background-color: #071F4A;
        background-image:
            radial-gradient(420px 320px at 0% 100%, rgb(244 130 31 / 0.35), transparent 70%),
            url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cg fill='none' stroke='%23fff' stroke-opacity='.06' stroke-width='1.2'%3E%3Crect x='16' y='16' width='24' height='24'/%3E%3Crect x='16' y='16' width='24' height='24' transform='rotate(45 28 28)'/%3E%3Ccircle cx='28' cy='28' r='5'/%3E%3C/g%3E%3C/svg%3E"),
            linear-gradient(180deg, #05163A 0%, #09285B 100%);
        border-right: 3px solid #F4821F;
    }
    .fi-body .fi-sidebar .fi-sidebar-header { background-color: transparent; box-shadow: none; justify-content: flex-start; padding-inline: 20px; }
    .fi-body .fi-sidebar .fi-sidebar-nav { padding-inline: 14px; padding-block: 20px; row-gap: 20px; }
    .fi-body .fi-sidebar .fi-sidebar-group-label { color: #86A8D8; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; }
    .fi-body .fi-sidebar .fi-sidebar-group-btn .fi-icon,
    .fi-body .fi-sidebar .fi-icon-btn { color: #86A8D8; }
    .fi-body .fi-sidebar .fi-sidebar-item-btn { border-radius: 10px; padding: 11px 14px; }
    .fi-body .fi-sidebar .fi-sidebar-item-label { color: #B9CEEB; font-weight: 600; }
    .fi-body .fi-sidebar .fi-sidebar-item-btn > .fi-icon { color: #B9CEEB; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover { background-color: rgb(255 255 255 / 0.08); }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover > .fi-sidebar-item-label { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: linear-gradient(90deg, rgb(244 130 31 / 0.28), rgb(255 255 255 / 0.06)); box-shadow: inset 3px 0 0 #FFA03A; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-icon { color: #FFA03A; }
    .fi-body .fi-sidebar .fi-sidebar-item-grouped-border-part { background-color: rgb(185 206 235 / 0.3); }
    .fi-body .fi-sidebar .fi-badge { background-color: #FFA03A; color: #3F1B02; font-weight: 800; box-shadow: none; }
    .fi-body .fi-sidebar .fi-sidebar-footer { border-color: rgb(255 255 255 / 0.1); }
    .fi-body .fi-sidebar .fi-user-menu-trigger, .fi-body .fi-sidebar .fi-user-menu-trigger * { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-user-menu-trigger:hover { background-color: rgb(255 255 255 / 0.08); }
    .fi-body .fi-sidebar .fi-global-search-field .fi-input-wrp { background-color: rgb(255 255 255 / 0.08); box-shadow: none; }
    .fi-body .fi-sidebar .fi-global-search-field input { color: #FFFFFF; }
    .fi-body .fi-sidebar .fi-global-search-field input::placeholder { color: #86A8D8; }

    .fi-body .fi-header-heading { font-size: 26px; font-weight: 800; color: #071F4A; }
    .fi-body .fi-wi-stats-overview-stat { border-top: 3px solid #0C3070; }

    .fi-simple-layout {
        background-color: #071F4A;
        background-image:
            radial-gradient(520px 420px at 0% 100%, rgb(244 130 31 / 0.45), transparent 70%),
            radial-gradient(480px 380px at 100% 0%, rgb(37 89 168 / 0.5), transparent 70%),
            url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cg fill='none' stroke='%23fff' stroke-opacity='.07' stroke-width='1.2'%3E%3Crect x='16' y='16' width='24' height='24'/%3E%3Crect x='16' y='16' width='24' height='24' transform='rotate(45 28 28)'/%3E%3Ccircle cx='28' cy='28' r='5'/%3E%3C/g%3E%3C/svg%3E"),
            linear-gradient(135deg, #05163A, #09285B);
    }
    .fi-simple-main { border-radius: 20px; border-top: 4px solid #F4821F; box-shadow: 0 24px 60px rgb(3 14 38 / 0.45); }
    .fi-body .fi-section,
    .fi-body .fi-wi-stats-overview-stat,
    .fi-body .fi-ta-ctn { border-radius: 16px; box-shadow: none; border: 1px solid #E1E6EF; }
    .fi-body .fi-wi-stats-overview-stat-value { font-size: 30px; font-weight: 800; }
    .fi-body .fi-wi-stats-overview-stat.elwafa-stat-attention { border-color: #FFD0A0; }
    .fi-body .fi-wi-stats-overview-stat.elwafa-stat-attention .fi-wi-stats-overview-stat-value { color: #8F3F06; }
</style>
<style>
    .elwafa-departures { display: grid; gap: 18px 32px; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); }
    .elwafa-departure { display: block; border-radius: 10px; }
    .elwafa-departure:hover .elwafa-departure-name { color: #0C3070; }
    .elwafa-departure-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
    .elwafa-departure-name { font-size: 14px; font-weight: 700; color: #121A2B; }
    .elwafa-departure-detail { font-size: 12.5px; color: #525E75; margin-top: 2px; }
    .elwafa-departure-count { font-size: 13px; font-weight: 700; color: #121A2B; white-space: nowrap; }
    .elwafa-progress { height: 8px; border-radius: 999px; background: #EDF0F6; overflow: hidden; }
    .elwafa-progress-bar { height: 100%; border-radius: 999px; background: #0C3070; }
    .elwafa-progress-bar.is-full { background: #FFA03A; }
</style>
