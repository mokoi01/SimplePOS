<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
<style>
    .simplepos-dt-wrap .dt-container .dt-layout-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin: 0;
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

    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button {
        min-width: 2rem;
        height: 2rem;
        padding: 0 0.625rem;
        margin-left: 0.25rem;
        border: 1px solid #cbd7e3 !important;
        border-radius: 0.375rem;
        background: #ffffff !important;
        color: #344d65 !important;
        font-size: 0.75rem;
        box-shadow: none !important;
    }

    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
        background: #f3f7fb !important;
    }

    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button.current {
        background: #163a63 !important;
        border-color: #163a63 !important;
        color: #ffffff !important;
        font-weight: 600;
    }

    .simplepos-dt-wrap .dt-container .dt-paging .dt-paging-button.disabled {
        opacity: 0.45;
        cursor: default;
    }
</style>