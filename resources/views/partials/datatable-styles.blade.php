<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
<style>
    .simplepos-dt-wrap .dt-container .dt-layout-row,
    .simplepos-dt-wrap .dt-container > .row.mt-2 {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        column-gap: 1rem;
        row-gap: 1rem;
        margin: 1rem 0 0;
    }

    .simplepos-dt-wrap .dt-container .dt-length label,
    .simplepos-dt-wrap .dt-container .dt-search label,
    .simplepos-dt-wrap .dt-container .dt-info {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.75rem;
        color: #53677d;
        margin: 0;
        padding: 0;
    }

    .simplepos-dt-wrap .dt-container > .row.mt-2 > [class*="dt-layout-"] {
        min-width: 0;
        margin: 0;
    }

    .simplepos-dt-wrap .dt-container > .row.mt-2 .dt-paging,
    .simplepos-dt-wrap .dt-container > .row.mt-2 .pagination {
        margin: 0;
    }

    .simplepos-dt-wrap .dt-container .dt-length select,
    .simplepos-dt-wrap .dt-container .dt-search input {
        border: 1px solid #cbd7e3;
        border-radius: 0.375rem;
        background-color: #ffffff;
        color: #20354a;
        font-size: 0.75rem;
        padding: 0.375rem 0.625rem;
        margin: 0;
    }

    .simplepos-dt-wrap .dt-container .dt-search input:focus,
    .simplepos-dt-wrap .dt-container .dt-length select:focus {
        outline: 2px solid #2b6da8;
        outline-offset: 1px;
        border-color: #2b6da8;
    }

    .simplepos-dt-wrap table.dataTable {
        width: 100% !important;
        border: 1px solid #dbe3ec;
        border-collapse: collapse !important;
        margin-top: 0.75rem !important;
        margin-bottom: 0.75rem !important;
    }

    .simplepos-dt-wrap table.dataTable thead th {
        background-color: #f7f9fc;
        color: #344d65;
        font-size: 0.6875rem;
        font-weight: 600;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #dbe3ec;
        border-right: 1px solid #e7edf3;
        text-align: left;
    }

    .simplepos-dt-wrap table.dataTable tbody td {
        font-size: 0.75rem;
        color: #20354a;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e7edf3;
        border-right: 1px solid #eef2f6;
        vertical-align: middle;
        text-align: left;
    }

    .simplepos-dt-wrap table.dataTable thead th.text-end,
    .simplepos-dt-wrap table.dataTable tbody td.text-end { text-align: right; }

    .simplepos-dt-wrap table.dataTable thead th.text-center,
    .simplepos-dt-wrap table.dataTable tbody td.text-center { text-align: center; }

    .simplepos-dt-wrap table.dataTable tbody tr:hover td { background-color: #f3f7fb; }

    /* Reset wrapper pagination agar tidak menumpuk border */
    .simplepos-dt-wrap .dt-container .dt-paging,
    .simplepos-dt-wrap .dt-container .dt-paging ul.pagination,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none;
        border: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }

    /* Hilangkan border/background pada wrapper item (li / dt-paging-option) */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-option,
    .simplepos-dt-wrap .dt-container .dt-paging .page-item,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-item {
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Satu sumber border & ukuran untuk tombol DataTables + Bootstrap/Yajra */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button,
    .simplepos-dt-wrap .dt-container .dt-paging .page-link,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-link {
        box-sizing: border-box !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 2rem;
        height: 2rem;
        padding: 0 0.625rem !important;
        margin: 0 !important;
        border: 1px solid #cbd7e3 !important;
        border-radius: 0.375rem !important;
        background: #ffffff !important;
        color: #344d65 !important;
        font-size: 0.75rem;
        line-height: 1;
        text-decoration: none !important;
        box-shadow: none !important;
        cursor: pointer;
        pointer-events: auto !important;
    }

    /* Cegah elemen anak (span/a/button di dalam tombol) menggambar border/kotak sendiri */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button > *,
    .simplepos-dt-wrap .dt-container .dt-paging .page-link > *,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-link > * {
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        pointer-events: none;
    }

    /* Hover */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button:hover:not(.disabled):not(.current),
    .simplepos-dt-wrap .dt-container .dt-paging .page-link:hover:not(.disabled):not(.active):not([aria-current="page"]),
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-link:hover:not([aria-current="page"]):not([aria-disabled="true"]) {
        background: #f3f7fb !important;
    }

    /* Halaman aktif */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button.current,
    .simplepos-dt-wrap .dt-container .dt-paging .page-item.active .page-link,
    .simplepos-dt-wrap .dt-container .dt-paging .page-link[aria-current="page"],
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-item.active .page-link,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-link[aria-current="page"] {
        background: #163a63 !important;
        border-color: #163a63 !important;
        color: #ffffff !important;
        font-weight: 600;
        cursor: default;
        pointer-events: none;
    }

    /* Disabled */
    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button.disabled,
    .simplepos-dt-wrap .dt-container .dt-paging .page-item.disabled .page-link,
    .simplepos-dt-wrap nav[aria-label="pagination"] .pagination .page-item.disabled .page-link {
        opacity: 0.45;
        cursor: default;
        pointer-events: none;
    }
</style>