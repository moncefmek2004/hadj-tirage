// ============================================================
// public/js/main.js — JavaScript côté client
// ============================================================
// Rôle : validation des formulaires, interactions UI,
//        gestion du menu mobile, countdown timer.
//
// POURQUOI JavaScript côté client ?
// La validation JS donne un retour IMMÉDIAT à l'utilisateur
// SANS rechargement de page. Mais elle ne REMPLACE PAS la
// validation PHP côté serveur — un attaquant peut désactiver JS !
// On valide donc toujours des deux côtés.
// ============================================================

// ============================================================
// 1. MENU MOBILE
// ============================================================
(function initNavMobile() {
    const toggle = document.getElementById('navToggle');
    const links  = document.getElementById('navLinks');
    if (!toggle || !links) return;

    toggle.addEventListener('click', function () {
        const isOpen = links.classList.toggle('open');
        // Accessibilité : indiquer l'état du menu
        toggle.setAttribute('aria-expanded', isOpen);
    });

    // Fermer le menu si on clique ailleurs
    document.addEventListener('click', function (e) {
        if (!toggle.contains(e.target) && !links.contains(e.target)) {
            links.classList.remove('open');
        }
    });
})();

// ============================================================
// 2. DISPARITION AUTOMATIQUE DES MESSAGES FLASH
// ============================================================
(function autoHideFlash() {
    // Les messages flash se cachent après 5 secondes (l'animation CSS gère déjà 4.5s)
    setTimeout(function () {
        document.querySelectorAll('.flash').forEach(function (el) {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.5s ease';
            setTimeout(function () { el.remove(); }, 500);
        });
    }, 5000);
})();

// ============================================================
// 3. VALIDATION FORMULAIRE D'INSCRIPTION
// ============================================================
// Règles :
//   - Tous les champs obligatoires remplis
//   - Email au format valide
//   - Téléphone : 10 chiffres
//   - Âge >= 18 ans
//   - Mot de passe >= 8 caractères avec lettre+chiffre
//   - Confirmation mot de passe identique
// ============================================================

const registerForm = document.getElementById('registerForm');

if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
        // On empêche la soumission par défaut pour valider d'abord
        e.preventDefault();

        let isValid = true;

        // --- Champs à valider ---
        const fields = {
            nom:             { el: document.getElementById('nom'),             rule: 'required', min: 2 },
            prenom:          { el: document.getElementById('prenom'),          rule: 'required', min: 2 },
            email:           { el: document.getElementById('email'),           rule: 'email' },
            telephone:       { el: document.getElementById('telephone'),       rule: 'telephone' },
            date_naissance:  { el: document.getElementById('date_naissance'),  rule: 'age' },
            nationalite:     { el: document.getElementById('nationalite'),     rule: 'required' },
            mot_de_passe:    { el: document.getElementById('mot_de_passe'),    rule: 'password' },
            confirmation_mdp:{ el: document.getElementById('confirmation_mdp'),rule: 'confirm' },
        };

        // Effacer les erreurs précédentes
        clearAllErrors(registerForm);

        // Valider chaque champ
        for (let name in fields) {
            const { el, rule, min } = fields[name];
            if (!el) continue;

            const val = el.value.trim();

            if (rule === 'required') {
                if (!val || val.length < (min || 1)) {
                    showError(el, `Ce champ est obligatoire (min. ${min || 1} caractères).`);
                    isValid = false;
                }
            }
            else if (rule === 'email') {
                if (!validateEmail(val)) {
                    showError(el, "Adresse email invalide (ex: nom@domaine.com).");
                    isValid = false;
                }
            }
            else if (rule === 'telephone') {
                if (!validatePhone(val)) {
                    showError(el, "Numéro de téléphone invalide (10 chiffres requis).");
                    isValid = false;
                }
            }
            else if (rule === 'age') {
                const age = calculateAge(val);
                if (isNaN(age) || age < 18) {
                    showError(el, "Vous devez avoir au moins 18 ans pour vous inscrire.");
                    isValid = false;
                }
            }
            else if (rule === 'password') {
                if (!validatePassword(val)) {
                    showError(el, "Mot de passe : minimum 8 caractères, 1 lettre et 1 chiffre.");
                    isValid = false;
                }
            }
            else if (rule === 'confirm') {
                const pwd = document.getElementById('mot_de_passe');
                if (pwd && val !== pwd.value) {
                    showError(el, "Les mots de passe ne correspondent pas.");
                    isValid = false;
                }
            }
        }

        // Conditions générales
        const cgu = document.getElementById('accepter_cgu');
        if (cgu && !cgu.checked) {
            showError(cgu, "Vous devez accepter les conditions générales.");
            isValid = false;
        }

        if (isValid) {
            // Afficher un spinner sur le bouton
            const btn = registerForm.querySelector('[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner"></span> Inscription en cours...';
            }
            registerForm.submit(); // Soumettre au PHP
        }
    });

    // --- Validation en temps réel (feedback immédiat) ---
    // On écoute l'événement 'input' pour valider au fur et à mesure
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('input', function () {
            clearError(this);
            if (this.value && !validateEmail(this.value)) {
                showError(this, "Format d'email invalide.", false); // false = avertissement, pas erreur bloquante
            } else if (this.value) {
                markValid(this);
            }
        });
    }

    const mdpInput  = document.getElementById('mot_de_passe');
    const confInput = document.getElementById('confirmation_mdp');

    if (mdpInput) {
        mdpInput.addEventListener('input', function () {
            clearError(this);
            if (this.value && !validatePassword(this.value)) {
                showError(this, "Minimum 8 caractères, 1 lettre et 1 chiffre.", false);
            } else if (this.value) {
                markValid(this);
            }
            // Re-vérifier la confirmation si déjà saisie
            if (confInput && confInput.value) {
                clearError(confInput);
                if (confInput.value !== this.value) {
                    showError(confInput, "Les mots de passe ne correspondent pas.", false);
                } else {
                    markValid(confInput);
                }
            }
        });
    }

    if (confInput && mdpInput) {
        confInput.addEventListener('input', function () {
            clearError(this);
            if (this.value !== mdpInput.value) {
                showError(this, "Les mots de passe ne correspondent pas.", false);
            } else {
                markValid(this);
            }
        });
    }

    // Force de mot de passe (indicateur visuel)
    if (mdpInput) {
        const strengthBar = document.getElementById('passwordStrength');
        if (strengthBar) {
            mdpInput.addEventListener('input', function () {
                const score = getPasswordStrength(this.value);
                const labels = ['', 'Très faible', 'Faible', 'Moyen', 'Fort', 'Très fort'];
                const colors = ['', '#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];
                strengthBar.style.width = (score * 20) + '%';
                strengthBar.style.background = colors[score];
                const label = document.getElementById('strengthLabel');
                if (label) label.textContent = labels[score];
            });
        }
    }
}

// ============================================================
// 4. VALIDATION FORMULAIRE DE CONNEXION
// ============================================================
const loginForm = document.getElementById('loginForm');
console.log("Initialisation du formulaire de connexion...", loginForm);

if (loginForm) {
    window.setTimeout(() => {
        cosole.log("Formulaire de connexion trouvé :", loginForm)}
        
    , 5000);
    loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        console.log("Validation du formulaire de connexion...",loginForm);
        clearAllErrors(loginForm);
        let isValid = true;

        const email = document.getElementById('email');
        const mdp   = document.getElementById('mot_de_passe');

        console.log("Email:", email ? email.value : "Champ email non trouvé");
        console.log("Mot de passe:", mdp ? (mdp.value ? "Saisi" : "Vide") : "Champ mot de passe non trouvé");

        if (!email || !validateEmail(email.value.trim())) {
            showError(email, "Email invalide.");
            isValid = false;
        }
        if (!mdp || !mdp.value.trim()) {
            showError(mdp, "Le mot de passe est requis.");
            isValid = false;
        }

        if (isValid) {
            const btn = loginForm.querySelector('[type="submit"]');
            if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Connexion...'; }
            loginForm.submit();
        }
    });
}

// ============================================================
// 5. VALIDATION FORMULAIRE CONFIGURATION TIRAGE (admin)
// ============================================================
const tirageForm = document.getElementById('tirageForm');

if (tirageForm) {
    tirageForm.addEventListener('submit', function (e) {
        e.preventDefault();
        clearAllErrors(tirageForm);
        let isValid = true;

        const titre    = document.getElementById('titre');
        const nbGagn   = document.getElementById('nb_gagnants');
        const dateDeb  = document.getElementById('date_debut_inscription');
        const dateFin  = document.getElementById('date_fin_inscription');
        const dateTir  = document.getElementById('date_tirage');

        if (!titre || titre.value.trim().length < 3) {
            showError(titre, "Le titre doit contenir au moins 3 caractères.");
            isValid = false;
        }

        if (!nbGagn || parseInt(nbGagn.value) < 1) {
            showError(nbGagn, "Le nombre de gagnants doit être >= 1.");
            isValid = false;
        }

        // Vérification de la cohérence des dates
        if (dateDeb && dateFin && dateTir) {
            const d1 = new Date(dateDeb.value);
            const d2 = new Date(dateFin.value);
            const d3 = new Date(dateTir.value);
            const now = new Date();

            // Check future date only on creation
            const actionInput = document.querySelector('input[name="post_action"]');
            if (actionInput && actionInput.value === 'creer') {
                if (d1 < now) {
                    showError(dateDeb, "La date de début d'inscription doit être dans le futur.");
                    isValid = false;
                }
            }
            if (d2 <= d1) {
                showError(dateFin, "La date de fin doit être après la date de début.");
                isValid = false;
            }
            if (d3 <= d2) {
                showError(dateTir, "La date du tirage doit être après la clôture des inscriptions.");
                isValid = false;
            }
        }

        if (isValid) tirageForm.submit();
    });
}

// ============================================================
// 6. COUNTDOWN TIMER (compte à rebours)
// ============================================================
// Affiche un compte à rebours vers la date du prochain tirage
// ============================================================
const countdownEl = document.getElementById('countdown');

if (countdownEl) {
    const targetDate = new Date(countdownEl.getAttribute('data-date'));

    function updateCountdown() {
        const now  = new Date();
        const diff = targetDate - now;

        if (diff <= 0) {
            countdownEl.innerHTML = '<p class="text-center">Le tirage est en cours ou terminé.</p>';
            return;
        }

        // Calcul des unités de temps
        const days    = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours   = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);

        // Mise à jour des éléments HTML
        const update = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = String(val).padStart(2, '0'); // Toujours 2 chiffres
        };
        update('cd-days',    days);
        update('cd-hours',   hours);
        update('cd-minutes', minutes);
        update('cd-seconds', seconds);
    }

    updateCountdown();
    setInterval(updateCountdown, 1000); // Mise à jour chaque seconde
}

// ============================================================
// 7. CONFIRMATION DE SUPPRESSION / ACTIONS DANGEREUSES
// ============================================================
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-confirm]');
    if (btn) {
        const msg = btn.getAttribute('data-confirm') || "Êtes-vous sûr de vouloir effectuer cette action ?";
        if (!confirm(msg)) {
            e.preventDefault();
        }
    }
});

// ============================================================
// FONCTIONS UTILITAIRES
// ============================================================

/**
 * validateEmail(email) - Vérifie le format d'un email
 * Regex expliquée : [^@\s]+ = chars avant @, ensuite domaine.extension
 */
function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/**
 * validatePhone(phone) - Vérifie un numéro de téléphone algérien/international
 * Accepte : 0XXXXXXXXX, +213XXXXXXXXX, espaces/tirets tolérés
 */
function validatePhone(phone) {
    const cleaned = phone.replace(/[\s\-\(\)]/g, '');
    return /^(\+213|0)[567]\d{8}$/.test(cleaned) ||  // Algérie mobile
           /^\+?[0-9]{9,15}$/.test(cleaned);           // International
}

/**
 * validatePassword(pwd) - Vérifie la sécurité du mot de passe
 * Règles : >= 8 chars, au moins 1 lettre, au moins 1 chiffre
 */
function validatePassword(pwd) {
    return pwd.length >= 8 && /[a-zA-Z]/.test(pwd) && /[0-9]/.test(pwd);
}

/**
 * calculateAge(dateStr) - Calcule l'âge à partir d'une date
 */
function calculateAge(dateStr) {
    if (!dateStr) return NaN;
    const birth = new Date(dateStr);
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    return age;
}

/**
 * getPasswordStrength(pwd) - Score de 0 à 5
 */
function getPasswordStrength(pwd) {
    if (!pwd) return 0;
    let score = 0;
    if (pwd.length >= 8)  score++;
    if (pwd.length >= 12) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^a-zA-Z0-9]/.test(pwd)) score++;
    return score;
}

/**
 * showError(el, msg, scroll) - Affiche un message d'erreur sous un champ
 */
function showError(el, msg, scroll = true) {
    if (!el) return;
    el.classList.add('is-invalid');
    el.classList.remove('is-valid');

    // Chercher ou créer l'élément d'erreur
    let errEl = el.parentNode.querySelector('.form-error');
    if (!errEl) {
        errEl = document.createElement('span');
        errEl.className = 'form-error';
        el.parentNode.appendChild(errEl);
    }
    errEl.textContent = msg;

    // Faire défiler vers le premier champ en erreur
    if (scroll) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

/**
 * clearError(el) - Efface l'erreur d'un champ
 */
function clearError(el) {
    if (!el) return;
    el.classList.remove('is-invalid');
    const errEl = el.parentNode.querySelector('.form-error');
    if (errEl) errEl.remove();
}

/**
 * markValid(el) - Marque un champ comme valide (bordure verte)
 */
function markValid(el) {
    if (!el) return;
    el.classList.remove('is-invalid');
    el.classList.add('is-valid');
}

/**
 * clearAllErrors(form) - Efface toutes les erreurs d'un formulaire
 */
function clearAllErrors(form) {
    form.querySelectorAll('.is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
        el.classList.remove('is-valid');
    });
    form.querySelectorAll('.form-error').forEach(el => el.remove());
}
