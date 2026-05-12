(function () {
    'use strict';

    var form = document.getElementById('form-inscription');
    var errBox = document.getElementById('form-errors');
    var btnSubmit = document.getElementById('btn-submit');
    var alertOk = document.getElementById('alert-success');
    var dateInput = document.getElementById('date_naissance');
    var csrfReady = false;

    if (!form || !errBox) return;

    function showErrors(messages) {
        if (!messages.length) {
            errBox.hidden = true;
            errBox.textContent = '';
            return;
        }
        errBox.hidden = false;
        errBox.innerHTML = messages.map(function (m) {
            return '<div>' + escapeHtml(m) + '</div>';
        }).join('');
    }

    function escapeHtml(s) {
        var div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function todayYmd() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
    }

    if (dateInput) {
        dateInput.setAttribute('max', todayYmd());
    }

    function checkUrlSuccess() {
        try {
            var p = new URLSearchParams(window.location.search);
            if (p.get('ok') === '1' && alertOk) {
                alertOk.hidden = false;
            }
        } catch (e) { /* ignore */ }
    }

    checkUrlSuccess();

    function removeCsrfInputs() {
        form.querySelectorAll('input[name="csrf_token"]').forEach(function (el) {
            el.remove();
        });
    }

    function attachCsrf(token) {
        removeCsrfInputs();
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = token;
        form.insertBefore(input, form.firstChild);
        csrfReady = true;
    }

    function loadCsrf() {
        return fetch('csrf.php', { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) {
                if (!r.ok) throw new Error('Jeton de sécurité indisponible (' + r.status + ').');
                return r.json();
            })
            .then(function (data) {
                if (!data || typeof data.token !== 'string' || !data.token.length) {
                    throw new Error('Réponse jeton invalide.');
                }
                attachCsrf(data.token);
            })
            .catch(function (err) {
                showErrors([err.message || 'Impossible de charger la session PHP (csrf.php). Utilisez un serveur avec PHP.']);
            });
    }

    loadCsrf();

    function validate() {
        var messages = [];
        var prenom = form.prenom && form.prenom.value.trim();
        var nom = form.nom && form.nom.value.trim();
        var email = form.email && form.email.value.trim();
        var tel = form.telephone && form.telephone.value.trim();
        var dateN = form.date_naissance && form.date_naissance.value;
        var filiere = form.filiere && form.filiere.value;
        var niveau = form.niveau && form.niveau.value;
        var charte = form.charte && form.charte.checked;

        if (!csrfReady) messages.push('Chargement du jeton de sécurité en cours… Patientez une seconde.');

        if (!prenom || prenom.length < 2) messages.push('Indiquez un prénom (au moins 2 caractères).');
        if (!nom || nom.length < 2) messages.push('Indiquez un nom (au moins 2 caractères).');
        if (!email) messages.push('Indiquez une adresse e-mail.');
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) messages.push('Format d’e-mail invalide.');
        if (!tel) messages.push('Indiquez un numéro de téléphone.');
        else if (!/^[0-9+\s().-]{8,20}$/.test(tel)) messages.push('Numéro de téléphone invalide.');
        if (!dateN) messages.push('Indiquez votre date de naissance.');
        if (!filiere) messages.push('Choisissez une filière.');
        if (!niveau) messages.push('Choisissez un niveau.');
        if (!charte) messages.push('Vous devez accepter le traitement des données.');

        return messages;
    }

    form.addEventListener('submit', function (e) {
        var messages = validate();
        showErrors(messages);
        if (messages.length) {
            e.preventDefault();
            errBox.focus();
            return;
        }
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.classList.add('is-loading');
        }
    });

    form.addEventListener('input', function () {
        if (!errBox.hidden) showErrors([]);
    });

    form.addEventListener('change', function () {
        if (!errBox.hidden) showErrors([]);
    });
})();
