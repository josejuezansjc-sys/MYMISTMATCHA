/* ════════════════════════════════════════════
   dashboard-php.js
   Bridges the PHP dashboard with AJAX actions
   (favorites toggle, profile/settings saves, avatar)
   Replaces the localStorage calls in dashboard-new.js
═══════════════════════════════════════════════════ */
(function () {
    'use strict';

    // MM_USER, MM_FAV_IDS, CSRF_TOKEN, AJAX_URL injected by PHP

    /* ── CSRF-aware POST helper ─────────────────────────── */
    async function post(data) {
        data.csrf_token = CSRF_TOKEN;
        const res = await fetch(AJAX_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data),
        });
        return res.json();
    }

    /* ── Alert box helper ────────────────────────────────── */
    function showAlert(containerId, msg, ok = true) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.className = 'alert-box ' + (ok ? 'success' : 'error');
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(() => (el.style.display = 'none'), 3500);
    }

    /* ── Navigation (section switching) ─────────────────── */
    function goTo(id) {
        document.querySelectorAll('.dashboard-section').forEach(s => s.classList.remove('active'));
        const target = document.getElementById(id);
        if (target) target.classList.add('active');
        const dd = document.getElementById('dropdownMenu');
        if (dd) dd.classList.remove('show');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Nav links (header nav + dropdown)
    document.querySelectorAll('.mm-nav-link').forEach(link => {
        link.addEventListener('click', e => {
            const href = link.getAttribute('href') || '';
            if (href.startsWith('#')) {
                e.preventDefault();
                goTo(href.slice(1));
            }
        });
    });

    // Browse products button in favorites empty state
    document.querySelectorAll('[data-target]').forEach(btn => {
        btn.addEventListener('click', () => goTo(btn.dataset.target));
    });

    window.mmGoTo = goTo;

    /* ── Profile dropdown toggle ─────────────────────────── */
    const profileBtn   = document.getElementById('profileBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    if (profileBtn && dropdownMenu) {
        profileBtn.addEventListener('click', e => {
            e.preventDefault();
            dropdownMenu.classList.toggle('show');
        });
        document.addEventListener('click', e => {
            if (!profileBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
            }
        });
    }

    /* ── Cart button ─────────────────────────────────────── */
    const cartBtn = document.getElementById('cartBtn');
    if (cartBtn) {
        cartBtn.addEventListener('click', e => {
            e.preventDefault();
            goTo('cart');
        });
    }

    /* ── Favorite heart buttons ──────────────────────────── */
    let favIds = Array.isArray(window.MM_FAV_IDS) ? [...MM_FAV_IDS] : [];

    function isFav(id) { return favIds.includes(Number(id)); }

    function updateFavUI(productId, adding) {
        const numId = Number(productId);
        document.querySelectorAll('.mm-fav-btn[data-product-id="' + productId + '"]').forEach(btn => {
            btn.classList.toggle('mm-fav-active', adding);
            btn.innerHTML = adding
                ? '<i class="fa-solid fa-heart"></i>'
                : '<i class="fa-regular fa-heart"></i>';
            btn.classList.remove('mm-heart-pop');
            void btn.offsetWidth;
            btn.classList.add('mm-heart-pop');
            btn.addEventListener('animationend', () => btn.classList.remove('mm-heart-pop'), { once: true });
        });

        // Update counts
        const count = document.getElementById('homeFavCount');
        const badge = document.getElementById('mmDropFavCount');
        if (count) count.textContent = favIds.length;
        if (badge) {
            badge.textContent = favIds.length;
            badge.style.display = favIds.length > 0 ? 'inline-flex' : 'none';
        }
    }

    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('.mm-fav-btn');
        if (!btn) return;
        e.stopPropagation();

        const pid     = btn.dataset.productId;
        const adding  = !isFav(pid);

        // Optimistic update
        if (adding) {
            favIds.push(Number(pid));
        } else {
            favIds = favIds.filter(id => id !== Number(pid));
        }
        updateFavUI(pid, adding);

        // Sync with server
        const result = await post({ action: 'toggle_fav', product_id: pid });
        if (result.error) {
            // Rollback
            if (adding) favIds = favIds.filter(id => id !== Number(pid));
            else        favIds.push(Number(pid));
            updateFavUI(pid, !adding);
            if (typeof showNotification === 'function') showNotification(result.error, 'error');
        }
    });

    /* ── Status buttons (profile) ────────────────────────── */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.mm-status-opt');
        if (!btn) return;
        document.querySelectorAll('.mm-status-opt').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const dot = document.getElementById('mmStatusDot');
        if (dot) dot.style.background = btn.dataset.color;

        const badge = document.getElementById('piStatus');
        if (badge) badge.innerHTML = '<span class="mm-status-badge ' + btn.dataset.status + '">'
                                   + btn.dataset.status.charAt(0).toUpperCase() + btn.dataset.status.slice(1)
                                   + '</span>';
    });

    /* ── Save Profile ────────────────────────────────────── */
    const saveProfileBtn = document.getElementById('mmSaveProfile');
    if (saveProfileBtn) {
        saveProfileBtn.addEventListener('click', async () => {
            const bd     = document.getElementById('mmBdInput')?.value   || '';
            const dn     = document.getElementById('mmDnInput')?.value   || '';
            const status = document.querySelector('.mm-status-opt.active')?.dataset.status || 'online';

            const result = await post({
                action:       'save_profile',
                display_name: dn,
                birthdate:    bd,
                status,
            });

            if (result.error) {
                showAlert('profileAlert', result.error, false);
            } else {
                showAlert('profileAlert', 'Profile saved successfully!', true);
                // Update visible name
                const nameEl = document.getElementById('mmCardName');
                const userNameEl = document.getElementById('userName');
                if (dn && nameEl) nameEl.textContent = dn;
                if (dn && userNameEl) userNameEl.textContent = dn;
            }
        });
    }

    /* ── Avatar upload (base64 stored; for production use server upload) ── */
    const avatarInput = document.getElementById('mmAvatarUpload');
    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = async function (ev) {
                const dataURL = ev.target.result;
                // Update visible avatar
                const img  = document.getElementById('mmAvatarImg');
                const icon = document.getElementById('mmAvatarIcon');
                if (img)  { img.src = dataURL; img.style.display = 'block'; }
                if (icon) icon.style.display = 'none';
                const hImg  = document.querySelector('#mmHeaderAvatar img');
                const hIcon = document.querySelector('#mmHeaderAvatar i');
                if (hImg)  { hImg.src = dataURL; hImg.style.display = 'inline'; }
                if (hIcon) hIcon.style.display = 'none';

                if (typeof showNotification === 'function') {
                    showNotification('Photo updated (session only – set up server upload for permanent storage)', 'success');
                }
            };
            reader.readAsDataURL(file);
        });
    }

    /* ── Settings: Change Username ───────────────────────── */
    document.getElementById('stSaveUser')?.addEventListener('click', async () => {
        const newUser = document.getElementById('stNewUser')?.value.trim();
        if (!newUser) { showAlert('settingsAlert', 'Enter a new username.', false); return; }
        if (newUser.length < 3) { showAlert('settingsAlert', 'Username must be at least 3 characters.', false); return; }

        const result = await post({ action: 'change_username', new_username: newUser });
        if (result.error) { showAlert('settingsAlert', result.error, false); return; }

        showAlert('settingsAlert', 'Username updated to "' + newUser + '"!', true);
        document.getElementById('stCurUser').value = newUser;
        document.getElementById('stNewUser').value  = '';
        const nameEl = document.getElementById('userName');
        if (nameEl) nameEl.textContent = newUser;
    });

    /* ── Settings: Change Email ──────────────────────────── */
    document.getElementById('stSaveEmail')?.addEventListener('click', async () => {
        const ne = document.getElementById('stNewEmail')?.value.trim();
        const ce = document.getElementById('stConfEmail')?.value.trim();
        if (!ne)     { showAlert('settingsAlert', 'Enter new email.', false); return; }
        if (ne !== ce){ showAlert('settingsAlert', 'Emails do not match.', false); return; }

        const result = await post({ action: 'change_email', new_email: ne });
        if (result.error) { showAlert('settingsAlert', result.error, false); return; }

        showAlert('settingsAlert', 'Email updated!', true);
        document.getElementById('stCurEmail').value  = ne;
        document.getElementById('stNewEmail').value  = '';
        document.getElementById('stConfEmail').value = '';
    });

    /* ── Settings: Change Password ───────────────────────── */
    document.getElementById('stSavePw')?.addEventListener('click', async () => {
        const cur = document.getElementById('stCurPw')?.value;
        const nw  = document.getElementById('stNewPw')?.value;
        const cnf = document.getElementById('stConfPw')?.value;
        if (!cur) { showAlert('settingsAlert', 'Enter current password.', false); return; }
        if (!nw || nw.length < 6) { showAlert('settingsAlert', 'New password must be at least 6 characters.', false); return; }
        if (nw !== cnf) { showAlert('settingsAlert', 'New passwords do not match.', false); return; }

        const result = await post({
            action:           'change_password',
            current_password: cur,
            new_password:     nw,
            confirm_password: cnf,
        });
        if (result.error) { showAlert('settingsAlert', result.error, false); return; }

        showAlert('settingsAlert', 'Password changed successfully!', true);
        document.getElementById('stCurPw').value  = '';
        document.getElementById('stNewPw').value  = '';
        document.getElementById('stConfPw').value = '';
        document.getElementById('mmStrengthBox').style.display = 'none';
    });

    /* ── Password strength meter ─────────────────────────── */
    document.getElementById('stNewPw')?.addEventListener('input', function () {
        const pw  = this.value;
        const box = document.getElementById('mmStrengthBox');
        const bar = document.getElementById('mmStrBar');
        const txt = document.getElementById('mmStrText');
        if (!pw) { if (box) box.style.display = 'none'; return; }
        if (box) box.style.display = 'block';

        let score = 0;
        if (pw.length >= 8)         score++;
        if (pw.length >= 12)        score++;
        if (/[A-Z]/.test(pw))       score++;
        if (/[0-9]/.test(pw))       score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;

        const levels = [
            { label:'Very Weak',  color:'#F44336', w:'18%'  },
            { label:'Weak',       color:'#FF9800', w:'36%'  },
            { label:'Fair',       color:'#FFC107', w:'56%'  },
            { label:'Strong',     color:'#8BC34A', w:'78%'  },
            { label:'Very Strong',color:'#4CAF50', w:'100%' },
        ];
        const lvl = levels[Math.min(score, 4)];
        if (bar) { bar.style.width = lvl.w; bar.style.background = lvl.color; }
        if (txt) { txt.textContent = lvl.label; txt.style.color = lvl.color; }
    });

    /* ── Password eye toggles ────────────────────────────── */
    document.querySelectorAll('.mm-eye').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.target);
            if (!input) return;
            input.type = input.type === 'text' ? 'password' : 'text';
            const icon = this.querySelector('i');
            if (icon) icon.className = input.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
        });
    });

}());
