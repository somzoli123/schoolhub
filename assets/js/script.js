// Oldalsó menü megnyitása telefonon
var menuToggle = document.getElementById('menuToggle');
var sidebar = document.getElementById('sidebar');

if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('open');
    });
}

// Megerősítés törlés előtt: <form data-confirm="Üzenet">
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.getAttribute('data-confirm'))) {
            event.preventDefault();
        }
    });
});
