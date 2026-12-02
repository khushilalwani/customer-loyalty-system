
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // MOBILE SIDEBAR
    // ==========================================

    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');

    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });

        document.addEventListener('click', (event) => {
            const clickedOutsideSidebar = !sidebar.contains(event.target);
            const clickedOutsideButton = !menuToggle.contains(event.target);

            if (
                sidebar.classList.contains('show') &&
                clickedOutsideSidebar &&
                clickedOutsideButton
            ) {
                sidebar.classList.remove('show');
            }
        });
    }


    // ==========================================
    // PASSWORD SHOW / HIDE EYE TOGGLE
    // ==========================================

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-toggle-password]');

        if (!button) return;

        const inputId = button.getAttribute('data-toggle-password');
        const passwordInput = document.getElementById(inputId);

        if (!passwordInput) return;

        const showing = passwordInput.type === 'password';

        passwordInput.type = showing ? 'text' : 'password';

        const icon = button.querySelector('i');

        if (icon) {
            icon.classList.toggle('bi-eye', !showing);
            icon.classList.toggle('bi-eye-slash', showing);
        }

        button.setAttribute(
            'aria-label',
            showing ? 'Hide password' : 'Show password'
        );
    });


    // ==========================================
    // PHONE NUMBER: ALLOW ONLY 10 DIGITS
    // ==========================================

    document.querySelectorAll('input[name="phone"]').forEach((input) => {

        input.setAttribute('maxlength', '10');
        input.setAttribute('inputmode', 'numeric');

        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 10);
        });

    });


    // ==========================================
    // DEMO TOAST
    // ==========================================

    document.querySelectorAll('[data-demo]').forEach((element) => {

        element.addEventListener('click', (event) => {

            if (element.tagName === 'A') {
                event.preventDefault();
            }

            const toast = document.getElementById('demoToast');

            if (toast && window.bootstrap) {
                window.bootstrap.Toast.getOrCreateInstance(toast).show();
            }

        });

    });


    // ==========================================
    // CLIENT-SIDE TABLE SEARCH
    // ==========================================

    document.querySelectorAll('[data-search]').forEach((input) => {

        input.addEventListener('input', () => {

            const table = document.querySelector(input.dataset.search);

            if (!table) return;

            table.querySelectorAll('tbody tr').forEach((row) => {

                const matches = row.innerText
                    .toLowerCase()
                    .includes(input.value.toLowerCase());

                row.style.display = matches ? '' : 'none';

            });

        });

    });


    // ==========================================
    // PROTOTYPE SCANNER FEEDBACK
    // ==========================================

    const scanForm = document.getElementById('scanForm');

    if (scanForm) {

        scanForm.addEventListener('submit', (event) => {

            event.preventDefault();

            document.getElementById('scanResult')?.classList.remove('d-none');

        });

    }

});
