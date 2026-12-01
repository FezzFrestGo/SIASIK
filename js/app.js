/* Script sederhana: hilangkan pesan alert otomatis setelah 6 detik */
document.addEventListener('DOMContentLoaded', function() {
    var alerts = document.querySelectorAll('.alert-auto');
    alerts.forEach(function(el) {
        setTimeout(function() {
            el.style.display = 'none';
        }, 6000);
    });
});
