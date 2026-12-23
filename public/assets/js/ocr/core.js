var ROUTE_REQUEST_HOOK;
var AUTO_LOAD = true;
var IS_FILTER_APPLIED = false;
var CURRENT_SORT_KEYWORD = '';

// Read saved view mode from localStorage
var savedMode = localStorage.getItem('ocr_view_mode');
window.currentViewMode = (savedMode === 'table' || savedMode === 'grid') ? savedMode : 'grid';

function getDefaultStartDate() {
    let el = $('#startDate');
    if (el.attr('data-default')) return el.attr('data-default');
    if (el.val()) return el.val();
    let now = new Date();
    let day = now.getDay();
    let diff = now.getDate() - day + (day === 0 ? -6 : 1);
    let d = new Date(now.setDate(diff));
    let month = String(d.getMonth() + 1).padStart(2, '0');
    let date = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${month}-${date}`;
}

function getDefaultEndDate() {
    let el = $('#endDate');
    if (el.attr('data-default')) return el.attr('data-default');
    if (el.val()) return el.val();
    let now = new Date();
    let day = now.getDay();
    let diff = now.getDate() + (day === 0 ? 0 : (7 - day));
    let d = new Date(now.setDate(diff));
    let month = String(d.getMonth() + 1).padStart(2, '0');
    let date = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${month}-${date}`;
}

$(document).ready(function () {
    applyViewMode();

    if (AUTO_LOAD) {
        IS_FILTER_APPLIED = true;
        let search = $('#search').val() || '';
        let startDate = $('#startDate').val() || '';
        let endDate = $('#endDate').val() || '';
        let limit = $('#limit').val() || 100;
        loadData(search, startDate, endDate, limit, 1);
    }

    // Handle form filter submit
    $('#filterForm').on('submit', function (e) {
        e.preventDefault();
        IS_FILTER_APPLIED = true;
        let search = $('#search').val() || '';
        let startDate = $('#startDate').val() || '';
        let endDate = $('#endDate').val() || '';
        let limit = $('#limit').val() || 100;

        loadData(search, startDate, endDate, limit, 1);

        let dropdownEl = document.getElementById('filterDropdown');
        if (dropdownEl) {
            let instance = bootstrap.Dropdown.getOrCreateInstance(dropdownEl);
            if (instance) instance.hide();
        }
    });

    // Handle pagination clicks
    $(document).on('click', '.pagination-link', function (e) {
        e.preventDefault();

        if ($(this).parent().hasClass('disabled') || $(this).parent().hasClass('active')) {
            return;
        }

        let page = $(this).data('page');
        let search = $('#search').val() || '';
        let startDate = $('#startDate').val() || '';
        let endDate = $('#endDate').val() || '';
        let limit = $('#limit').val() || 100;

        loadData(search, startDate, endDate, limit, page);
    });

    // Handle Sorting clicks
    $(document).on('click', '.sortable-col', function () {
        let column = $(this).data('sort-col');
        let currentOrder = $(this).data('sort-dir');

        let newOrder = (currentOrder === 'ASC') ? 'DESC' : 'ASC';
        CURRENT_SORT_KEYWORD = column + '|' + newOrder;

        let search = $('#search').val() || '';
        let startDate = $('#startDate').val() || '';
        let endDate = $('#endDate').val() || '';
        let limit = $('#limit').val() || 100;

        loadData(search, startDate, endDate, limit, 1);
    });

    // Handle View Toggle Click
    $(document).on('click', '.view_toggle', function () {
        let newMode = $(this).attr('data-view');
        if (!newMode || window.currentViewMode === newMode) return;

        window.currentViewMode = newMode;
        localStorage.setItem('ocr_view_mode', newMode);
        applyViewMode();

        if (IS_FILTER_APPLIED || AUTO_LOAD) {
            let search = $('#search').val() || '';
            let startDate = $('#startDate').val() || '';
            let endDate = $('#endDate').val() || '';
            let limit = $('#limit').val() || 100;
            let page = 1;
            let activePageLink = $('.pagination .active .page-link').text();
            if (activePageLink && !isNaN(parseInt(activePageLink))) {
                page = parseInt(activePageLink);
            }

            loadData(search, startDate, endDate, limit, page);
        }
    });

    // Handle Filter Reset
    $('#resetFilter').on('click', function (e) {
        e.preventDefault();
        $('#search').val('');
        $('#startDate').val('');
        $('#endDate').val('');
        $('#limit').val('100');

        let dropdownEl = document.getElementById('filterDropdown');
        if (dropdownEl) {
            let instance = bootstrap.Dropdown.getOrCreateInstance(dropdownEl);
            if (instance) instance.hide();
        }

        CURRENT_SORT_KEYWORD = '';
        IS_FILTER_APPLIED = true;
        loadData('', '', '', 100, 1);
    });

    // Handle Refresh Button
    $('#refresh').on('click', function (e) {
        e.preventDefault();
        IS_FILTER_APPLIED = true;
        let search = $('#search').val() || '';
        let startDate = $('#startDate').val() || '';
        let endDate = $('#endDate').val() || '';
        let limit = $('#limit').val() || 100;
        loadData(search, startDate, endDate, limit, 1);
    });
});

function initHook(route, autoLoad = true) {
    ROUTE_REQUEST_HOOK = route;
    AUTO_LOAD = (autoLoad !== false);
    IS_FILTER_APPLIED = AUTO_LOAD;
}

function renderActiveFilters(search, startDate, endDate, limit, sort_keyword) {
    let container = $('#active-filters-badges');
    if (container.length === 0) {
        $('#table-container').prepend('<div id="active-filters-badges" class="mb-3 mt-1"></div>');
        container = $('#active-filters-badges');
    }

    container.empty();
    let badgesHtml = '';

    if (search) {
        badgesHtml += `<span class="badge bg-info-subtle text-info border border-info-subtle me-2 mb-2"><i class="fa-solid fa-magnifying-glass me-1"></i> Pencarian: ${$('<div>').text(search).html()}</span>`;
    }
    if (startDate && endDate) {
        badgesHtml += `<span class="badge bg-warning-subtle text-warning border border-warning-subtle me-2 mb-2"><i class="fa-regular fa-calendar me-1"></i> Tgl: ${startDate} s/d ${endDate}</span>`;
    } else if (startDate) {
        badgesHtml += `<span class="badge bg-warning-subtle text-warning border border-warning-subtle me-2 mb-2"><i class="fa-regular fa-calendar me-1"></i> Tgl Mulai: ${startDate}</span>`;
    } else if (endDate) {
        badgesHtml += `<span class="badge bg-warning-subtle text-warning border border-warning-subtle me-2 mb-2"><i class="fa-regular fa-calendar me-1"></i> Tgl Akhir: ${endDate}</span>`;
    }

    if (limit && limit != 100) {
        badgesHtml += `<span class="badge bg-secondary-subtle text-secondary border me-2 mb-2"><i class="fa-solid fa-list-ol me-1"></i> Baris: ${limit}</span>`;
    }
    if (sort_keyword) {
        let parts = sort_keyword.split('|');
        if (parts.length === 2) {
            let colName = parts[0];
            let sortDir = parts[1] === 'ASC' ? 'Naik' : 'Turun';
            if (colName === 'name') colName = 'Nama Dokumen';
            else if (colName === 'extension') colName = 'Tipe Media';
            else if (colName === 'size') colName = 'Ukuran';
            else if (colName === 'last_modified') colName = 'Tanggal Upload';

            badgesHtml += `<span class="badge bg-primary-subtle text-primary border border-primary-subtle me-2 mb-2"><i class="fa-solid fa-sort me-1"></i> Urutan: ${colName} (${sortDir})</span>`;
        }
    }

    if (badgesHtml !== '') {
        container.addClass('mb-3 mt-1').html(`<strong class="me-2 text-muted" style="font-size:0.85em;">Filter Aktif:</strong> ` + badgesHtml);
    } else {
        container.removeClass('mb-3 mt-1');
    }
}

function loadData(search = '', startDate = '', endDate = '', limit = 100, page = 1) {
    if ($('#tableOverlay').length === 0) {
        $('#table-container').append(
            '<div id="tableOverlay" class="load_async_overlay">' +
            '<i class="fas fa-spinner fa-spin"></i>' +
            '<span>Sedang memuat data...</span>' +
            '</div>'
        );
    }
    $('#tableOverlay').show();

    renderActiveFilters(search, startDate, endDate, limit, CURRENT_SORT_KEYWORD);

    $.ajax({
        url: ROUTE_REQUEST_HOOK,
        type: 'GET',
        data: {
            search: search,
            startDate: startDate,
            endDate: endDate,
            limit: limit,
            page: page,
            sorting_keyword: CURRENT_SORT_KEYWORD,
            view_mode: window.currentViewMode || 'grid',
            applied: IS_FILTER_APPLIED ? 1 : 0
        },
        success: function (response) {
            $('#load_data_async').html(response);
            applyViewMode();
        },
        error: function () {
            $('#load_data_async').html('<div class="alert alert-danger text-center m-3">Gagal memuat data. Silakan coba lagi.</div>');
        },
        complete: function () {
            $('#tableOverlay').hide();
        }
    });
}

function applyViewMode() {
    let mode = window.currentViewMode || 'grid';
    $('.view_toggle').removeClass('active btn-primary text-white').addClass('btn-outline-primary');
    if (mode === 'grid') {
        $('#label_view_grid').removeClass('btn-outline-primary').addClass('active btn-primary text-white');
    } else {
        $('#label_view_table').removeClass('btn-outline-primary').addClass('active btn-primary text-white');
    }
}
