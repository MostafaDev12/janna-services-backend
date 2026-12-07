        /* Pagination (resources/views/pagination/janna.blade.php). Themed through Bootstrap 5's own
           --bs-pagination-* variables; buttons are separated and rounded instead of joined.
           Responsive behaviour follows the width the control actually has (container queries), so
           the admin table area next to the sidebar collapses like a phone screen does. */
        .janna-pagination { container: janna-pagination / inline-size; margin-top: 1.5rem; display: flex; flex-direction: column; align-items: center; gap: .5rem; }
        .janna-pagination--admin { margin-top: 1rem; flex-direction: row; flex-wrap: wrap; justify-content: space-between; gap: .5rem 1rem; }
        .janna-pagination__summary { margin: 0; font-size: .875rem; color: #6b7280; }
        .janna-pagination .pagination {
            --bs-pagination-padding-x: .75rem;
            --bs-pagination-padding-y: 0;
            --bs-pagination-font-size: .875rem;
            --bs-pagination-color: #1f2937;
            --bs-pagination-bg: #fff;
            --bs-pagination-border-color: #dfe3e8;
            --bs-pagination-border-radius: .5rem;
            --bs-pagination-hover-color: var(--brand-primary);
            --bs-pagination-hover-bg: var(--brand-primary-soft);
            --bs-pagination-hover-border-color: var(--brand-primary);
            --bs-pagination-focus-color: var(--brand-primary);
            --bs-pagination-focus-bg: #fff;
            --bs-pagination-focus-box-shadow: 0 0 0 .2rem color-mix(in srgb, var(--brand-primary) 35%, transparent);
            --bs-pagination-active-color: #fff;
            --bs-pagination-active-bg: var(--brand-primary);
            --bs-pagination-active-border-color: var(--brand-primary);
            --bs-pagination-disabled-color: #9ca3af;
            --bs-pagination-disabled-bg: #f3f4f6;
            --bs-pagination-disabled-border-color: #e5e7eb;
            flex-wrap: wrap;
            justify-content: center;
            gap: .375rem;
            margin: 0;
        }
        .janna-pagination .page-item .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .375rem;
            min-width: 2.375rem;
            height: 2.375rem;
            margin: 0;
            line-height: 1;
            border-radius: var(--bs-pagination-border-radius);
        }
        .janna-pagination .page-item.active .page-link { font-weight: 600; }
        .janna-pagination .page-item.disabled .page-link--step { cursor: not-allowed; }
        .janna-pagination .page-item.disabled .page-link--gap { background: transparent; border-color: transparent; }
        .janna-pagination__icon { width: 16px; height: 16px; flex: none; }
        .janna-pagination .janna-pagination__narrow { display: none; }

        /* Narrow (phones, and the admin table area on tablets): arrows only, distant pages collapse. */
        @container janna-pagination (max-width: 639.98px) {
            .janna-pagination .janna-pagination__far { display: none; }
            .janna-pagination .janna-pagination__narrow { display: list-item; }
            .janna-pagination__label {
                position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
                overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
            }
        }
        /* Very narrow: slightly tighter so the collapsed set fits on one line at a 360px viewport. */
        @container janna-pagination (max-width: 419.98px) {
            .janna-pagination .pagination { --bs-pagination-padding-x: .5rem; gap: .25rem; }
            .janna-pagination .page-item .page-link { min-width: 2.125rem; height: 2.25rem; }
            .janna-pagination .page-item .page-link--gap { min-width: 1.25rem; padding-inline: 0; }
        }
        /* Narrowest (e.g. the admin content area on a 360px phone). */
        @container janna-pagination (max-width: 319.98px) {
            .janna-pagination .pagination { gap: .1875rem; }
            .janna-pagination .page-item .page-link { min-width: 2rem; }
            .janna-pagination .page-item .page-link--gap { min-width: 1rem; }
        }
