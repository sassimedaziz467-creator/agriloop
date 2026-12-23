<?php

declare(strict_types=1);

require_once __DIR__ . '/config/session.php';

$currentUser = $_SESSION['user'] ?? null;

function eSignalement(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AgriLoop — Signaler un avis</title>
  <link rel="stylesheet" href="views/frontoffice/styles.css">
  <link rel="stylesheet" href="views/frontoffice/freshcart-template.css">
  <link rel="stylesheet" href="signalement.css">
  <link rel="stylesheet" href="views/frontoffice/agriloop-template.css">
</head>
<body>
  <div class="page page-wide">
    <header class="site-header">
      <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"></span>AgriLoop</a>
      <nav class="main-nav" aria-label="Navigation principale">
        <a href="index.php">Accueil</a>
        <a href="views/frontoffice/association.php">Associations</a>
        <a href="views/frontoffice/don.php">Dons</a>
        <a href="offres.php">Offres</a>
        <a href="avis.php">Avis</a>
        <a href="signalement.php" aria-current="page">Signaler un avis</a>
        <?php if ($currentUser): ?>
          <a href="views/frontoffice/logout.php">Deconnexion</a>
        <?php else: ?>
          <a href="views/frontoffice/login.php">Connexion</a>
        <?php endif; ?>
      </nav>
    </header>
    <div class="fo-layout">
      <aside class="fo-sidebar" aria-label="Menu utilisateur">
        <p>ESPACE UTILISATEUR</p>
        <a href="index.php">Accueil</a>
        <a href="offres.php">Offres</a>
        <a href="avis.php">Avis</a>
        <a class="active" href="signalement.php">Signaler un avis</a>
        <?php if ($currentUser): ?>
          <a href="views/frontoffice/profil.php">Mon profil</a>
          <a href="views/frontoffice/logout.php">Deconnexion</a>
        <?php else: ?>
          <a href="views/frontoffice/register.php">Inscription</a>
          <a href="views/frontoffice/login.php">Connexion</a>
        <?php endif; ?>
      </aside>
      <main class="content fo-main">
    <div class="page-heading">
      <div>
        <p class="eyebrow">Espace communautaire</p>
        <h1>Signaler un avis</h1>
        <p class="subtitle">Aidez-nous à maintenir un espace respectueux et fiable.</p>
      </div>
    </div>
    <p id="authNotice" role="status"></p>
    <p class="erreur" id="pageError" role="alert"></p>
    <form id="formSignalement" novalidate>
      <div class="champ">
        <label for="avis">Avis *</label>
        <select id="avis" name="avis" required>
          <option value="" disabled selected>Chargement des avis...</option>
        </select>
        <div class="erreur" id="err-avis"></div>
      </div>
      <div class="champ">
        <label for="motif">Motif *</label>
        <select id="motif" name="motif" required>
          <option value="" disabled selected>Choisir...</option>
          <option value="spam">Spam</option>
          <option value="injurieux">Propos injurieux</option>
          <option value="faux">Faux avis</option>
          <option value="autre">Autre</option>
        </select>
        <div class="erreur" id="err-motif"></div>
      </div>
      <div class="champ pleine-largeur">
        <label for="description">Description *</label>
        <textarea id="description" name="description" maxlength="4000" required></textarea>
        <div class="erreur" id="err-description"></div>
      </div>
      <div class="actions"><button type="submit">Envoyer</button></div>
      <p class="message" id="message" role="status"></p>
    </form>

    <section class="user-reports" aria-label="Mes signalements">
      <h2>Mes signalements</h2>
      <div id="reports" aria-live="polite"></div>
    </section>
      </main>
    </div>
  </div>

  <script>
    const apiUrl = 'api/avis.php';
    const form = document.getElementById('formSignalement');
    const avisSelect = form.elements.avis;
    const authNotice = document.getElementById('authNotice');
    const pageError = document.getElementById('pageError');
    const message = document.getElementById('message');
    const reportsContainer = document.getElementById('reports');
    let state = null;

    async function apiRequest(action, data) {
      const options = data === undefined
        ? { headers: { Accept: 'application/json' } }
        : {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': state.csrfToken
            },
            body: JSON.stringify({ ...data, action })
          };
      const url = data === undefined
        ? `${apiUrl}?action=${encodeURIComponent(action)}`
        : apiUrl;
      const response = await fetch(url, options);
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.error || 'Une erreur est survenue.');
      }
      return result;
    }

    async function importLegacyData() {
      if (!state.authenticated) return false;
      const postsRaw = localStorage.getItem('agriloopPosts');
      const reportsRaw = localStorage.getItem('agriloopReports');
      if (!postsRaw && !reportsRaw) return false;

      let posts;
      let reports;
      try {
        posts = postsRaw ? JSON.parse(postsRaw) : [];
        reports = reportsRaw ? JSON.parse(reportsRaw) : [];
      } catch (error) {
        throw new Error('Les anciennes donnees du navigateur sont illisibles; elles ont ete conservees.');
      }
      if (!Array.isArray(posts) || !Array.isArray(reports)) {
        throw new Error('Les anciennes donnees du navigateur ont un format invalide; elles ont ete conservees.');
      }

      let sourceId = localStorage.getItem('agriloopLegacySource');
      if (!sourceId) {
        sourceId = window.crypto?.randomUUID
          ? window.crypto.randomUUID()
          : `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
        localStorage.setItem('agriloopLegacySource', sourceId);
      }
      await apiRequest('import_legacy', { posts, reports, sourceId });
      localStorage.removeItem('agriloopPosts');
      localStorage.removeItem('agriloopReports');
      return true;
    }

    function renderReports(reports) {
      reportsContainer.innerHTML = '';
      if (!state.authenticated) {
        reportsContainer.textContent = 'Connectez-vous pour consulter vos signalements.';
        return;
      }
      if (!reports.length) {
        reportsContainer.textContent = 'Vous n’avez pas encore envoyé de signalement.';
        return;
      }
      reports.forEach(report => {
        const article = document.createElement('article');
        article.className = 'user-report';
        article.dataset.reportId = report.id;
        article.innerHTML = `
          <h3>${escapeText(report.title)}</h3>
          <p>Envoye le ${escapeText(report.date)} · Statut : ${escapeText(report.statut)}</p>
          <p><strong>Motif :</strong> ${escapeText(report.motif)}</p>
          <p>${escapeText(report.description)}</p>
          ${report.canEdit ? `
            <div class="report-actions">
              <button type="button" data-action="edit-report">Modifier</button>
              <button type="button" data-action="delete-report">Supprimer</button>
            </div>
            <form class="report-edit-form" hidden>
              <label>Motif
                <select name="motif" required>
                  <option value="spam" ${report.motif === 'spam' ? 'selected' : ''}>Spam</option>
                  <option value="injurieux" ${report.motif === 'injurieux' ? 'selected' : ''}>Propos injurieux</option>
                  <option value="faux" ${report.motif === 'faux' ? 'selected' : ''}>Faux avis</option>
                  <option value="autre" ${report.motif === 'autre' ? 'selected' : ''}>Autre</option>
                </select>
              </label>
              <label>Description
                <textarea name="description" maxlength="4000" required>${escapeText(report.description)}</textarea>
              </label>
              <button type="submit">Enregistrer</button>
              <button type="button" data-action="cancel-report">Annuler</button>
            </form>
          ` : ''}
        `;
        reportsContainer.appendChild(article);
      });
    }

    async function loadState() {
      state = await apiRequest('state');
      const requestedReview = new URLSearchParams(window.location.search).get('avis');
      avisSelect.innerHTML = '<option value="" disabled selected>Choisir...</option>' +
        state.posts.map(post =>
          `<option value="${post.id}">${escapeText(post.titre)} — ${escapeText(post.auteur)}</option>`
        ).join('');
      if (requestedReview && state.posts.some(post => String(post.id) === requestedReview)) {
        avisSelect.value = requestedReview;
      }

      authNotice.innerHTML = state.authenticated
        ? `Connecte en tant que ${escapeText(state.user.name)}.`
        : 'Connectez-vous pour envoyer un signalement. <a href="views/frontoffice/login.php">Se connecter</a>';
      form.querySelectorAll('select, textarea, button').forEach(control => {
        control.disabled = !state.authenticated;
      });
      renderReports(state.reports || []);
    }

    function escapeText(value) {
      const span = document.createElement('span');
      span.textContent = String(value ?? '');
      return span.innerHTML;
    }

    reportsContainer.addEventListener('click', async event => {
      const button = event.target.closest('[data-action]');
      if (!button) return;
      const article = button.closest('.user-report');
      if (button.dataset.action === 'edit-report') {
        article.querySelector('.report-edit-form').hidden = false;
        return;
      }
      if (button.dataset.action === 'cancel-report') {
        article.querySelector('.report-edit-form').hidden = true;
        return;
      }
      if (button.dataset.action !== 'delete-report') return;
      if (!window.confirm('Supprimer ce signalement ?')) return;
      pageError.textContent = '';
      try {
        await apiRequest('delete_report', { reportId: article.dataset.reportId });
        await loadState();
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    reportsContainer.addEventListener('submit', async event => {
      const editForm = event.target.closest('.report-edit-form');
      if (!editForm) return;
      event.preventDefault();
      pageError.textContent = '';
      try {
        await apiRequest('update_report', {
          reportId: editForm.closest('.user-report').dataset.reportId,
          motif: editForm.elements.motif.value,
          description: editForm.elements.description.value
        });
        await loadState();
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      pageError.textContent = '';
      message.style.display = 'none';
      try {
        await apiRequest('report', {
          reviewId: avisSelect.value,
          motif: form.elements.motif.value,
          description: form.elements.description.value
        });
        form.reset();
        await loadState();
        message.textContent = 'Merci, votre signalement a bien ete enregistre.';
        message.style.display = 'block';
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    async function initialize() {
      await loadState();
      if (await importLegacyData()) {
        await loadState();
      }
    }

    initialize().catch(error => {
      pageError.textContent = error.message;
    });
  </script>
</body>
</html>
