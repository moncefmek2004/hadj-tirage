<?php
// ============================================================
// informations.php — Page d'informations et règles
// ============================================================
require_once __DIR__ . '/config/config.php';
$page_title = "Informations";
include __DIR__ . '/includes/header.php';
?>

<div class="info-page">
    <h1 class="section-title" style="text-align:left;margin-bottom:36px;">Informations & Règles du Tirage</h1>

    <div class="info-section">
        <h2>📋 Conditions de participation</h2>
        <ul class="info-list">
            <li>Être âgé(e) d'au moins <strong>18 ans</strong> à la date d'inscription.</li>
            <li>Posséder un compte <strong>validé par l'administration</strong>.</li>
            <li>S'inscrire uniquement pendant la <strong>période d'inscription ouverte</strong>.</li>
            <li>N'avoir <strong>pas été sélectionné</strong> lors de l'un des <?= TIRAGES_EXCLUSION ?> derniers tirages.</li>
            <li>Fournir des informations d'identité exactes et vérifiables.</li>
        </ul>
    </div>

    <div class="info-section">
        <h2>⚖️ Système d'équité — Entrées multiples</h2>
        <p>Pour garantir une équité maximale, les candidats non sélectionnés bénéficient d'un avantage cumulatif :</p>
        <ul class="info-list">
            <li>Chaque candidat commence avec <strong>1 entrée</strong> dans l'urne du tirage.</li>
            <li>Pour chaque tirage précédent où il n'a <strong>pas été sélectionné</strong>, il reçoit <strong>+1 entrée supplémentaire</strong>.</li>
            <li>Exemple : un candidat ayant participé à 4 tirages sans succès aura <strong>5 entrées</strong> pour le suivant.</li>
            <li>Un gagnant repart à <strong>0 entrée</strong> après son exclusion temporaire.</li>
        </ul>
    </div>

    <div class="info-section">
        <h2>⏳ Exclusion temporaire des gagnants</h2>
        <ul class="info-list">
            <li>Tout candidat sélectionné est <strong>exclu des <?= TIRAGES_EXCLUSION ?> prochains tirages</strong>.</li>
            <li>Cette règle s'applique automatiquement — aucune action manuelle n'est nécessaire.</li>
            <li>Après les <?= TIRAGES_EXCLUSION ?> tirages d'exclusion, le candidat peut se réinscrire normalement.</li>
        </ul>
    </div>

    <div class="info-section">
        <h2>🔄 Déroulement du tirage</h2>
        <ul class="info-list">
            <li>Le tirage est effectué électroniquement par l'administration à la date prévue.</li>
            <li>L'algorithme génère une liste pondérée selon le nombre d'entrées de chaque participant.</li>
            <li>La sélection est aléatoire et vérifiable.</li>
            <li>Les gagnants sont <strong>notifiés immédiatement</strong> par notification sur la plateforme.</li>
            <li>Les résultats sont <strong>publiés publiquement</strong> sur la page des résultats.</li>
        </ul>
    </div>

    <div class="info-section">
        <h2>📅 Calendrier type</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Étape</th><th>Description</th></tr>
                </thead>
                <tbody>
                    <tr><td>Ouverture inscriptions</td><td>Les candidats peuvent s'inscrire sur la plateforme.</td></tr>
                    <tr><td>Clôture inscriptions</td><td>Aucune nouvelle inscription acceptée après cette date.</td></tr>
                    <tr><td>Tirage au sort</td><td>Sélection électronique des gagnants.</td></tr>
                    <tr><td>Publication résultats</td><td>Gagnants notifiés et résultats publiés.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="info-section">
        <h2>❓ Questions fréquentes</h2>

        <div style="margin-bottom:16px;">
            <strong>Puis-je m'inscrire plusieurs fois au même tirage ?</strong>
            <p style="margin-top:6px;color:var(--gray-600);">Non. Une seule inscription par tirage est autorisée. Cependant, vos entrées multiples vous donnent plus de chances d'être sélectionné.</p>
        </div>

        <div style="margin-bottom:16px;">
            <strong>Que se passe-t-il si je ne suis pas sélectionné ?</strong>
            <p style="margin-top:6px;color:var(--gray-600);">Vous recevez une entrée supplémentaire pour le prochain tirage. Vos chances augmentent à chaque participation.</p>
        </div>

        <div style="margin-bottom:16px;">
            <strong>Comment mon compte est-il validé ?</strong>
            <p style="margin-top:6px;color:var(--gray-600);">L'administration vérifie les informations soumises et active votre compte. Vous recevrez une notification dès la validation.</p>
        </div>

        <div>
            <strong>Mon compte peut-il être bloqué ?</strong>
            <p style="margin-top:6px;color:var(--gray-600);">Oui, en cas de fausses informations ou de comportement frauduleux. Contactez l'administration pour tout litige.</p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
