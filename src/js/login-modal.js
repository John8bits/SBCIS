(() => {
    const modal = document.getElementById('loginModal');
    if (!modal) return;
    const card = modal.querySelector('.login-modal-card');
    const password = document.getElementById('password');
    const toggle = document.getElementById('passwordToggle');
    let opener;

    function reveal(visible) {
        password.type = visible ? 'text' : 'password';
        toggle.querySelector('i').classList.toggle('fa-eye-slash', visible);
        toggle.querySelector('i').classList.toggle('fa-eye', !visible);
        toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    }

    window.openLoginModal = source => {
        opener = source || document.getElementById('openLogin');
        window.SBCISModalOrigin?.apply(card, source);
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('login-modal-open');
        card.scrollTop = 0;
        document.getElementById('email').focus({ preventScroll: true });
    };

    function close() {
        reveal(false);
        modal.classList.remove('active');
        document.body.classList.remove('login-modal-open');
        opener?.focus({ preventScroll: true });
        modal.setAttribute('aria-hidden', 'true');
    }

    for (const trigger of document.querySelectorAll('#openLogin, #footerLogin')) {
        trigger.addEventListener('click', event => {
            event.preventDefault();
            window.openLoginModal(trigger);
        });
    }
    document.getElementById('closeLogin').addEventListener('click', close);
    document.getElementById('loginOverlay').addEventListener('click', close);
    toggle.addEventListener('click', () => reveal(password.type === 'password'));
    modal.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
        if (event.key !== 'Tab') return;
        const controls = card.querySelectorAll('button:enabled, input:not([type="hidden"]), a[href]');
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
})();
