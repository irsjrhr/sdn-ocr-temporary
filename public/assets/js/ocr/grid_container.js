$(document).ready(function () {
    $(document).ajaxSuccess(function (event, xhr, settings) {
        if (typeof ROUTE_REQUEST_HOOK !== 'undefined' && settings && settings.url && settings.url.indexOf(ROUTE_REQUEST_HOOK) !== -1) {
            if (typeof applyViewMode === 'function') {
                applyViewMode();
            }
        }
    });
});
