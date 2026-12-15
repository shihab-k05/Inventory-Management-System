/* ============================================================
   INVENTORY MANAGEMENT SYSTEM - APP JS
   ============================================================ */

// Show toast notification - type: 'success' or 'error'
function showAlert(type, message) {
    if ($('#toastContainer').length === 0) {
        $('body').append('<div id="toastContainer"></div>');
    }
    var icon = type === 'success'
        ? '<i class="fas fa-check-circle"></i>'
        : '<i class="fas fa-exclamation-circle"></i>';

    var toast = $('<div class="toast-msg toast-' + type + '">' + icon + ' ' + message + '</div>');
    $('#toastContainer').append(toast);

    setTimeout(function () {
        toast.fadeOut(400, function () { $(this).remove(); });
    }, 3000);
}

$(document).ready(function () {

    // ---- Sidebar open/close ----
    $('#sidebarToggle').on('click', function () {
        $('#sidebar').addClass('open');
        $('#sidebarOverlay').addClass('open');
    });

    function closeSidebar() {
        $('#sidebar').removeClass('open');
        $('#sidebarOverlay').removeClass('open');
    }

    $('#sidebarClose').on('click', closeSidebar);
    $('#sidebarOverlay').on('click', closeSidebar);

    $('.nav-dropdown-toggle').on('click', function () {
        $(this).closest('.nav-dropdown').toggleClass('open');
    });

    // Close sidebar on nav link click (mobile)
    $('.nav-link-item').on('click', function () {
        if ($(window).width() < 992) closeSidebar();
    });

});
