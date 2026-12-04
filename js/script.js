document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.querySelector('.main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.innerHTML = open ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
        });
    }

    document.querySelectorAll('.password-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = button.parentElement.querySelector('input');
            var reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.innerHTML = reveal ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        });
    });

    document.querySelectorAll('[data-medical-consent]').forEach(function (checkbox) {
        var form = checkbox.closest('form');
        var fields = form ? form.querySelector('[data-medical-fields]') : null;
        if (fields) {
            checkbox.addEventListener('change', function () {
                fields.disabled = !checkbox.checked;
            });
        }
    });

    document.querySelectorAll('[data-purpose-select]').forEach(function (select) {
        var form = select.closest('form');
        var otherPurpose = form ? form.querySelector('[data-other-purpose]') : null;
        var otherInput = otherPurpose ? otherPurpose.querySelector('input') : null;
        if (otherPurpose && otherInput) {
            var updateOtherPurpose = function () {
                var required = select.value === 'other';
                otherPurpose.classList.toggle('is-hidden', !required);
                otherInput.disabled = !required;
                otherInput.required = required;
            };
            select.addEventListener('change', updateOtherPurpose);
            updateOtherPurpose();
        }
    });

    document.querySelectorAll('input[type="file"][data-max-file-size]').forEach(function (input) {
        input.addEventListener('change', function () {
            var maximum = Number(input.getAttribute('data-max-file-size'));
            var oversized = input.files && input.files.length && input.files[0].size > maximum;
            input.setCustomValidity(oversized ? 'Each document must be smaller than 5 MB.' : '');
        });
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.hasAttribute('data-search-form')) {
                var city = form.querySelector('[name="city"]');
                if (city) {
                    city.value = city.value.trim();
                    if (city.value.length > 100) {
                        event.preventDefault();
                        city.setCustomValidity('City search must be 100 characters or fewer.');
                        city.reportValidity();
                        city.addEventListener('input', function clearCityError() {
                            city.setCustomValidity('');
                            city.removeEventListener('input', clearCityError);
                        });
                        return;
                    }
                }
            }
            var password = form.querySelector('[name="password"]');
            var confirmation = form.querySelector('[name="confirm_password"]');
            if (password && confirmation && password.value !== confirmation.value) {
                event.preventDefault();
                confirmation.setCustomValidity('Passwords do not match.');
                confirmation.reportValidity();
                confirmation.addEventListener('input', function clearMismatch() {
                    confirmation.setCustomValidity('');
                    confirmation.removeEventListener('input', clearMismatch);
                });
            }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
        });
    });

    document.querySelectorAll('.alert-success').forEach(function (alert) {
        window.setTimeout(function () {
            alert.style.transition = 'opacity .35s ease';
            alert.style.opacity = '0';
            window.setTimeout(function () { alert.remove(); }, 400);
        }, 6000);
    });
});
