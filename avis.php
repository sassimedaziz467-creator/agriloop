<?php

declare(strict_types=1);

require_once __DIR__ . '/config/session.php';

$currentUser = $_SESSION['user'] ?? null;

function eAvis(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AgriLoop — Avis</title>
  <link rel="stylesheet" href="views/frontoffice/styles.css">
  <link rel="stylesheet" href="views/frontoffice/freshcart-template.css">
  <link rel="stylesheet" href="avis.css">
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
        <a href="avis.php" aria-current="page">Avis</a>
        <a href="signalement.php">Signaler un avis</a>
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
        <a class="active" href="avis.php">Avis</a>
        <a href="signalement.php">Signaler un avis</a>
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
        <h1>Laisser un avis</h1>
        <p class="subtitle">Partagez votre expérience avec la communauté AgriLoop.</p>
      </div>
    </div>
    <p id="authNotice" role="status"></p>
    <p class="erreur" id="pageError" role="alert"></p>
    <form id="formAvis" enctype="multipart/form-data" novalidate>
      <div class="champ">
        <label for="offre">Offre *</label>
        <select id="offre" name="offre" required>
          <option value="" disabled selected>Chargement des offres...</option>
        </select>
        <div class="erreur" id="err-offre"></div>
      </div>
      <div class="champ">
        <label for="titre">Titre *</label>
        <input type="text" id="titre" name="titre" maxlength="150" required>
        <div class="erreur" id="err-titre"></div>
      </div>
      <div class="champ">
        <label for="note">Note *</label>
        <input type="number" id="note" name="note" min="1" max="5" required>
        <div class="erreur" id="err-note"></div>
      </div>
      <div class="champ">
        <label for="fraicheur">Fraicheur du produit *</label>
        <input type="number" id="fraicheur" name="fraicheur" min="0" max="5" required>
        <div class="erreur" id="err-fraicheur"></div>
      </div>
      <div class="champ pleine-largeur">
        <label for="commentaire">Commentaire *</label>
        <textarea id="commentaire" name="commentaire" maxlength="4000" required></textarea>
        <div class="erreur" id="err-commentaire"></div>
      </div>
      <div class="champ pleine-largeur">
        <label for="image">Photo du produit (facultatif)</label>
        <label class="image-dropzone" id="imageDropZone" for="image">
          <span class="image-drop-icon" aria-hidden="true">+</span>
          <span class="image-drop-copy">
            <strong>Déposez une image ici</strong>
            <small>ou cliquez pour parcourir · JPG, PNG ou WEBP · 5 Mo max</small>
          </span>
          <input id="image" class="image-file-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="imageHelp imageError">
        </label>
        <small id="imageHelp" class="image-upload-help">L’image est facultative et sera ajoutée à votre avis.</small>
        <p id="imageError" class="image-upload-error" role="alert" hidden></p>
        <div id="imagePreview" class="image-preview" hidden>
          <img id="imagePreviewPhoto" alt="Apercu de l’image selectionnee">
          <div class="image-preview-copy">
            <strong id="imagePreviewName"></strong>
            <small id="imagePreviewSize"></small>
          </div>
          <button id="removeImage" class="button neutral" type="button">Retirer</button>
        </div>
      </div>
      <div class="actions">
        <button type="submit">Envoyer</button>
      </div>
      <p class="message" id="message" role="status"></p>
    </form>

    <section class="user-lists" aria-label="Mes listes">
      <div class="user-list-controls" role="group" aria-label="Gérer mes listes">
        <button id="blockedUsersToggle" class="user-list-toggle" type="button" aria-controls="blockedUsersPanel" aria-expanded="false">
          Personnes bloquées <span id="blockedUsersCount" class="user-list-count">0</span>
        </button>
        <button id="savedPostsToggle" class="user-list-toggle" type="button" aria-controls="savedPostsPanel" aria-expanded="false">
          Enregistrements <span id="savedPostsCount" class="user-list-count">0</span>
        </button>
      </div>
      <section id="blockedUsersPanel" class="user-list-panel blocked-users" aria-labelledby="blockedUsersTitle" hidden>
        <div class="blocked-users-heading">
          <div>
            <p class="eyebrow">Votre espace</p>
            <h2 id="blockedUsersTitle">Personnes bloquées</h2>
          </div>
        </div>
        <p class="blocked-users-help">Leurs avis et commentaires sont masqués uniquement pour vous.</p>
        <div id="blockedUsers" class="blocked-users-list" role="list" aria-live="polite"></div>
      </section>
      <section id="savedPostsPanel" class="user-list-panel saved-posts" aria-labelledby="savedPostsTitle" hidden>
        <div class="blocked-users-heading">
          <div>
            <p class="eyebrow">À retrouver plus tard</p>
            <h2 id="savedPostsTitle">Mes enregistrements</h2>
          </div>
        </div>
        <p class="blocked-users-help">Retrouve ici les avis que tu as enregistrés.</p>
        <div id="savedPosts" class="saved-posts-list" role="list" aria-live="polite"></div>
      </section>
    </section>

    <dialog id="reportDialog" class="report-dialog" aria-labelledby="reportDialogTitle">
      <form id="quickReportForm">
        <div class="report-dialog-content">
          <div class="report-dialog-heading">
            <div>
              <p class="eyebrow">Modération communautaire</p>
              <h2 id="reportDialogTitle">Signaler cet avis</h2>
            </div>
            <button id="closeReportDialog" class="button secondary report-dialog-close" type="button" aria-label="Fermer">×</button>
          </div>
          <p id="reportTarget" class="report-target"></p>
          <input type="hidden" name="reviewId">
          <div class="field">
            <label for="quickReportReason">Motif du signalement</label>
            <select id="quickReportReason" name="motif" required>
              <option value="" selected disabled>Choisir un motif...</option>
              <option value="spam">Spam</option>
              <option value="injurieux">Propos injurieux</option>
              <option value="faux">Faux avis</option>
              <option value="autre">Autre</option>
            </select>
          </div>
          <div class="field">
            <label for="quickReportDescription">Expliquez-nous le problème</label>
            <textarea id="quickReportDescription" name="description" minlength="3" maxlength="4000" rows="4" required></textarea>
          </div>
          <p id="reportError" class="alert error" role="alert" hidden></p>
          <div class="report-dialog-actions">
            <button class="button secondary" type="button" id="cancelReportDialog">Annuler</button>
            <button class="button" type="submit">Envoyer le signalement</button>
          </div>
        </div>
      </form>
    </dialog>

    <section class="feed" id="feed" aria-label="Avis de la communaute">
      <div class="feed-header"><h2>Avis publies</h2></div>
      <div id="posts" aria-live="polite"></div>
    </section>
      </main>
    </div>
  </div>

  <script>
    const apiUrl = 'api/avis.php';
    const form = document.getElementById('formAvis');
    const postsContainer = document.getElementById('posts');
    const offerSelect = form.elements.offre;
    const authNotice = document.getElementById('authNotice');
    const pageError = document.getElementById('pageError');
    const message = document.getElementById('message');
    const imageInput = form.elements.image;
    const imageDropZone = document.getElementById('imageDropZone');
    const imagePreview = document.getElementById('imagePreview');
    const imagePreviewPhoto = document.getElementById('imagePreviewPhoto');
    const imagePreviewName = document.getElementById('imagePreviewName');
    const imagePreviewSize = document.getElementById('imagePreviewSize');
    const imageError = document.getElementById('imageError');
    const reportDialog = document.getElementById('reportDialog');
    const quickReportForm = document.getElementById('quickReportForm');
    const reportTarget = document.getElementById('reportTarget');
    const reportError = document.getElementById('reportError');
    const blockedUsersContainer = document.getElementById('blockedUsers');
    const blockedUsersCount = document.getElementById('blockedUsersCount');
    const savedPostsContainer = document.getElementById('savedPosts');
    const savedPostsCount = document.getElementById('savedPostsCount');
    const blockedUsersPanel = document.getElementById('blockedUsersPanel');
    const savedPostsPanel = document.getElementById('savedPostsPanel');
    const blockedUsersToggle = document.getElementById('blockedUsersToggle');
    const savedPostsToggle = document.getElementById('savedPostsToggle');
    let imagePreviewGeneration = 0;
    let state = null;

    function clearImagePreview() {
      imagePreviewGeneration += 1;
      imagePreviewPhoto.removeAttribute('src');
      imagePreviewName.textContent = '';
      imagePreviewSize.textContent = '';
      imagePreview.hidden = true;
    }

    function validateImage(file) {
      if (file.size <= 0 || file.size > 5 * 1024 * 1024) {
        return 'L’image doit peser entre 1 octet et 5 Mo.';
      }
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        return 'Formats acceptés : JPG, PNG ou WEBP.';
      }
      return '';
    }

    function previewImage(file) {
      imageError.hidden = true;
      imageError.textContent = '';
      if (!file) {
        clearImagePreview();
        return;
      }
      const validationError = validateImage(file);
      if (validationError) {
        imageInput.value = '';
        clearImagePreview();
        imageError.textContent = validationError;
        imageError.hidden = false;
        return;
      }
      clearImagePreview();
      imagePreviewName.textContent = file.name;
      imagePreviewSize.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} Mo`;
      const generation = imagePreviewGeneration;
      const reader = new FileReader();
      reader.addEventListener('load', () => {
        if (generation !== imagePreviewGeneration || typeof reader.result !== 'string') return;
        imagePreviewPhoto.src = reader.result;
        imagePreview.hidden = false;
      });
      reader.addEventListener('error', () => {
        if (generation !== imagePreviewGeneration) return;
        imageInput.value = '';
        clearImagePreview();
        imageError.textContent = 'Impossible de lire l’image sélectionnée.';
        imageError.hidden = false;
      });
      reader.readAsDataURL(file);
    }

    function closeReportDialog() {
      reportDialog.close();
      quickReportForm.reset();
      reportError.textContent = '';
      reportError.hidden = true;
    }

    function openReportDialog(post) {
      if (typeof reportDialog.showModal !== 'function') {
        window.location.href = `signalement.php?avis=${encodeURIComponent(post.id)}`;
        return;
      }
      quickReportForm.reset();
      quickReportForm.elements.reviewId.value = post.id;
      reportTarget.textContent = `Avis concerné : ${post.titre}`;
      reportError.textContent = '';
      reportError.hidden = true;
      reportDialog.showModal();
      quickReportForm.elements.motif.focus();
    }

    function escapeText(value) {
      const span = document.createElement('span');
      span.textContent = String(value ?? '');
      return span.innerHTML;
    }

    async function apiRequest(action, data) {
      const headers = { Accept: 'application/json' };
      const options = { headers };
      if (data !== undefined) {
        options.method = 'POST';
        headers['X-CSRF-Token'] = state.csrfToken;
        if (data instanceof FormData) {
          data.set('action', action);
          options.body = data;
        } else {
          headers['Content-Type'] = 'application/json';
          options.body = JSON.stringify({ ...data, action });
        }
      }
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

    function toggleUserList(panel, toggle, otherPanel, otherToggle) {
      const shouldOpen = panel.hidden;
      panel.hidden = !shouldOpen;
      toggle.setAttribute('aria-expanded', String(shouldOpen));
      if (shouldOpen) {
        otherPanel.hidden = true;
        otherToggle.setAttribute('aria-expanded', 'false');
      }
    }

    blockedUsersToggle.addEventListener('click', () => {
      toggleUserList(blockedUsersPanel, blockedUsersToggle, savedPostsPanel, savedPostsToggle);
    });

    savedPostsToggle.addEventListener('click', () => {
      toggleUserList(savedPostsPanel, savedPostsToggle, blockedUsersPanel, blockedUsersToggle);
    });

    async function loadState() {
      state = await apiRequest('state');
      offerSelect.innerHTML = '<option value="" disabled selected>Choisir...</option>' +
        state.offers.map(offer =>
          `<option value="${offer.id}">${escapeText(offer.name)}</option>`
        ).join('');
      const requestedOffer = new URLSearchParams(window.location.search).get('offre');
      if (requestedOffer && state.offers.some(offer => String(offer.id) === requestedOffer)) {
        offerSelect.value = requestedOffer;
      }

      authNotice.innerHTML = state.authenticated
        ? `Connecte en tant que ${escapeText(state.user.name)}.`
        : 'Connectez-vous pour publier, commenter, voter, signaler ou enregistrer un avis. <a href="views/frontoffice/login.php">Se connecter</a>';
      const currentUserId = state.user ? Number(state.user.id) : 0;
      const reportedReviewIds = new Set((state.reports || [])
        .filter(report => Number(report.reporterId) === currentUserId)
        .map(report => String(report.reviewId)));
      const savedReviewIds = new Set((state.savedReviewIds || []).map(String));
      state.posts.forEach(post => {
        post.hasReported = reportedReviewIds.has(post.id);
        if (post.hasReported) post.canReport = false;
        post.isSaved = savedReviewIds.has(post.id);
      });
      form.querySelectorAll('input, select, textarea, button').forEach(control => {
        control.disabled = !state.authenticated;
      });
      renderBlockedUsers();
      renderSavedPosts();
      renderPosts(state.posts);
    }

    function renderBlockedUsers() {
      const blockedUsers = state.blockedUsers || [];
      blockedUsersCount.textContent = String(blockedUsers.length);
      blockedUsersContainer.innerHTML = '';

      if (!state.authenticated) {
        blockedUsersContainer.textContent = 'Connectez-vous pour gérer votre liste de blocage.';
        return;
      }
      if (!blockedUsers.length) {
        blockedUsersContainer.textContent = 'Vous n’avez bloqué personne.';
        return;
      }

      blockedUsers.forEach(user => {
        const row = document.createElement('div');
        row.className = 'blocked-user';
        row.setAttribute('role', 'listitem');
        const name = document.createElement('strong');
        name.textContent = user.name;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'blocked-user-unblock';
        button.dataset.action = 'unblock-user';
        button.dataset.userId = String(user.id);
        button.textContent = 'Débloquer';
        row.append(name, button);
        blockedUsersContainer.appendChild(row);
      });
    }

    function renderSavedPosts() {
      const savedReviewIds = (state.savedReviewIds || []).map(String);
      const postsById = new Map(state.posts.map(post => [post.id, post]));
      savedPostsCount.textContent = String(savedReviewIds.length);
      savedPostsContainer.innerHTML = '';

      if (!state.authenticated) {
        savedPostsContainer.textContent = 'Connectez-vous pour consulter vos enregistrements.';
        return;
      }
      if (!savedReviewIds.length) {
        savedPostsContainer.textContent = 'Vous n’avez encore enregistré aucun avis.';
        return;
      }

      savedReviewIds.forEach(reviewId => {
        const post = postsById.get(reviewId);
        const row = document.createElement('div');
        row.className = 'saved-post';
        row.setAttribute('role', 'listitem');
        const details = document.createElement('div');
        details.className = 'saved-post-details';
        if (post) {
          const link = document.createElement('a');
          link.className = 'saved-post-title';
          link.href = `#avis-${encodeURIComponent(post.id)}`;
          link.textContent = post.titre;
          const meta = document.createElement('small');
          meta.textContent = `${post.auteur} · ${post.offre}`;
          details.append(link, meta);
        } else {
          const unavailable = document.createElement('strong');
          unavailable.textContent = 'Publication indisponible';
          const meta = document.createElement('small');
          meta.textContent = 'Elle a peut-être été retirée ou masquée.';
          details.append(unavailable, meta);
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'saved-post-remove';
        button.dataset.action = 'unsave-saved-review';
        button.dataset.reviewId = reviewId;
        button.textContent = 'Retirer';
        row.append(details, button);
        savedPostsContainer.appendChild(row);
      });
    }

    function renderPosts(posts) {
      postsContainer.innerHTML = '';
      if (!posts.length) {
        postsContainer.textContent = 'Aucun avis publie pour le moment.';
        return;
      }

      posts.forEach(post => {
        const article = document.createElement('article');
        article.className = 'post';
        article.dataset.postId = post.id;
        article.id = `avis-${post.id}`;
        article.innerHTML = `
          <div class="post-entete">
            <div class="avatar">${escapeText(post.auteur.charAt(0).toUpperCase())}</div>
            <div>
              <strong>${escapeText(post.auteur)}</strong>
              <span class="post-meta">${escapeText(post.offre)} · ${escapeText(post.date)}</span>
            </div>
          </div>
          ${post.image ? `<div class="post-image-frame"><img class="post-image" src="${escapeText(post.image)}" alt="Image ajoutée à l’avis de ${escapeText(post.auteur)}" loading="lazy"></div>` : ''}
          <h3>${escapeText(post.titre)}</h3>
          <div class="post-notes">
            <span>Note : <b>${escapeText(post.note)}/5</b></span>
            <span>Fraicheur : <b>${escapeText(post.fraicheur)}/5</b></span>
          </div>
          <p class="post-commentaire">${escapeText(post.commentaire)}</p>
          <div class="post-compteurs">
            <span>${escapeText(post.likes)} J'aime</span>
            <span>${post.comments.length} commentaire(s)</span>
          </div>
          <div class="post-actions">
            <button type="button" class="post-action like ${post.liked ? 'active' : ''}" data-action="like" ${state.authenticated ? '' : 'disabled'}>J'aime</button>
            <button type="button" class="post-action vote ${post.vote === 'up' ? 'active' : ''}" data-action="up" ${state.authenticated ? '' : 'disabled'}>&#9650; <span>${escapeText(post.upvotes)}</span></button>
            <button type="button" class="post-action vote ${post.vote === 'down' ? 'active' : ''}" data-action="down" ${state.authenticated ? '' : 'disabled'}>&#9660; <span>${escapeText(post.downvotes)}</span></button>
            <button type="button" class="post-action" data-action="comment" ${state.authenticated ? '' : 'disabled'}>Commenter</button>
            <button type="button" class="post-action report" data-action="report"
              ${state.authenticated && post.canReport ? '' : 'disabled'}
              title="${post.hasReported ? 'Vous avez déjà signalé cet avis.' : post.canReport ? '' : (state.authenticated ? 'Vous ne pouvez pas signaler votre propre avis.' : 'Connectez-vous pour signaler un avis.')}">
              ${post.hasReported ? 'Déjà signalé' : state.authenticated && !post.canReport ? 'Votre avis' : 'Signaler'}
            </button>
            <button type="button" class="post-action save-review ${post.isSaved ? 'active' : ''}" data-action="save-review" aria-pressed="${post.isSaved ? 'true' : 'false'}" ${state.authenticated ? '' : 'disabled'}>
              ${post.isSaved ? 'Enregistré' : 'Enregistrer'}
            </button>
            ${post.canBlock ? `<button type="button" class="post-action block-user" data-action="block-user" data-user-id="${escapeText(post.blockUserId)}">Bloquer</button>` : ''}
            ${post.canEdit ? `
              <button type="button" class="post-action" data-action="edit-review">Modifier mon avis</button>
              <button type="button" class="post-action danger" data-action="delete-review">Supprimer mon avis</button>
            ` : ''}
          </div>
          ${post.canEdit ? `
            <form class="review-edit-form" hidden>
              <label>Titre <input name="titre" maxlength="150" value="${escapeText(post.titre)}" required></label>
              <label>Note <input name="note" type="number" min="1" max="5" value="${escapeText(post.note)}" required></label>
              <label>Fraicheur <input name="fraicheur" type="number" min="0" max="5" value="${escapeText(post.fraicheur)}" required></label>
              <label>Commentaire <textarea name="commentaire" maxlength="4000" required>${escapeText(post.commentaire)}</textarea></label>
              <button type="submit">Enregistrer les modifications</button>
              <button type="button" data-action="cancel-review">Annuler</button>
            </form>
          ` : ''}
          <div class="comments">
            ${post.comments.map(comment => `
              <div class="comment" data-comment-id="${comment.id}">
                <div class="comment-avatar">${escapeText(comment.auteur.charAt(0).toUpperCase())}</div>
                <div class="comment-bulle">
                  <strong>${escapeText(comment.auteur)}</strong>
                  <span class="comment-text">${escapeText(comment.texte)}</span>
                  ${comment.canEdit ? `
                    <div class="comment-actions">
                      <button type="button" data-action="edit-comment">Modifier</button>
                      <button type="button" data-action="delete-comment">Supprimer</button>
                    </div>
                    <form class="comment-edit-form" hidden>
                      <input name="texte" maxlength="2000" value="${escapeText(comment.texte)}" required>
                      <button type="submit">Enregistrer</button>
                      <button type="button" data-action="cancel-comment">Annuler</button>
                    </form>
                  ` : ''}
                </div>
              </div>
            `).join('')}
            ${state.authenticated ? `
              <form class="comment-form">
                <input type="text" name="commentaire" maxlength="2000" placeholder="Ecrire un commentaire..." required>
                <button type="submit">Publier</button>
              </form>
            ` : ''}
          </div>
        `;
        postsContainer.appendChild(article);
      });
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
      const result = await apiRequest('import_legacy', { posts, reports, sourceId });
      localStorage.removeItem('agriloopPosts');
      localStorage.removeItem('agriloopReports');
      const imported = result.imported;
      if (imported.posts || imported.comments || imported.reports) {
        message.textContent = `Import termine : ${imported.posts} avis, ${imported.comments} commentaire${imported.comments === 1 ? '' : 's'} et ${imported.reports} signalement${imported.reports === 1 ? '' : 's'}.`;
        message.style.display = 'block';
      }
      return true;
    }

    imageInput.addEventListener('change', () => {
      previewImage(imageInput.files[0]);
    });

    document.getElementById('removeImage').addEventListener('click', () => {
      imageInput.value = '';
      previewImage(null);
    });

    ['dragenter', 'dragover'].forEach(eventName => {
      imageDropZone.addEventListener(eventName, event => {
        event.preventDefault();
        if (!imageInput.disabled) imageDropZone.classList.add('is-dragging');
      });
    });

    ['dragleave', 'drop'].forEach(eventName => {
      imageDropZone.addEventListener(eventName, event => {
        event.preventDefault();
        imageDropZone.classList.remove('is-dragging');
      });
    });

    imageDropZone.addEventListener('drop', event => {
      if (imageInput.disabled || !event.dataTransfer.files.length) return;
      imageInput.files = event.dataTransfer.files;
      previewImage(imageInput.files[0]);
    });

    document.getElementById('closeReportDialog').addEventListener('click', closeReportDialog);
    document.getElementById('cancelReportDialog').addEventListener('click', closeReportDialog);

    quickReportForm.addEventListener('submit', async event => {
      event.preventDefault();
      reportError.textContent = '';
      reportError.hidden = true;
      const submitButton = quickReportForm.querySelector('button[type="submit"]');
      submitButton.disabled = true;
      try {
        await apiRequest('report', {
          reviewId: quickReportForm.elements.reviewId.value,
          motif: quickReportForm.elements.motif.value,
          description: quickReportForm.elements.description.value
        });
        const reportedReviewId = quickReportForm.elements.reviewId.value;
        const reportedPost = state.posts.find(post => post.id === reportedReviewId);
        if (reportedPost) {
          reportedPost.canReport = false;
          reportedPost.hasReported = true;
        }
        closeReportDialog();
        renderPosts(state.posts);
        message.textContent = 'Votre signalement a été transmis à la modération.';
        message.style.display = 'block';
      } catch (error) {
        reportError.textContent = error.message;
        reportError.hidden = false;
      } finally {
        submitButton.disabled = false;
      }
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      pageError.textContent = '';
      message.style.display = 'none';
      const selectedImage = imageInput.files[0];
      if (selectedImage) {
        const validationError = validateImage(selectedImage);
        if (validationError) {
          imageError.textContent = validationError;
          imageError.hidden = false;
          imageInput.focus();
          return;
        }
      }
      try {
        const reviewData = new FormData();
        reviewData.set('offerId', form.elements.offre.value);
        reviewData.set('titre', form.elements.titre.value);
        reviewData.set('note', form.elements.note.value);
        reviewData.set('fraicheur', form.elements.fraicheur.value);
        reviewData.set('commentaire', form.elements.commentaire.value);
        const image = selectedImage;
        if (image) reviewData.set('image', image);
        await apiRequest('create_review', reviewData);
        form.reset();
        clearImagePreview();
        await loadState();
        message.textContent = 'Merci, votre avis a bien ete publie.';
        message.style.display = 'block';
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    postsContainer.addEventListener('click', async event => {
      const button = event.target.closest('[data-action]');
      if (!button) return;
      const article = button.closest('.post');
      const action = button.dataset.action;

      if (action === 'block-user') {
        const blockedUserId = button.dataset.userId;
        if (!blockedUserId) return;
        if (!window.confirm(
          'Bloquer cette personne ? Ses avis et commentaires ne seront plus affichés pour vous.'
        )) return;
        pageError.textContent = '';
        try {
          await apiRequest('block_user', { userId: blockedUserId });
          await loadState();
          message.textContent = 'Cette personne a été bloquée. Ses contenus sont maintenant masqués.';
          message.style.display = 'block';
        } catch (error) {
          pageError.textContent = error.message;
        }
        return;
      }

      if (action === 'save-review') {
        const post = state.posts.find(item => item.id === article.dataset.postId);
        if (!post) return;
        pageError.textContent = '';
        try {
          await apiRequest(post.isSaved ? 'unsave_review' : 'save_review', {
            reviewId: post.id
          });
          await loadState();
          message.textContent = post.isSaved
            ? 'Avis retiré de tes enregistrements.'
            : 'Avis ajouté à tes enregistrements.';
          message.style.display = 'block';
        } catch (error) {
          pageError.textContent = error.message;
        }
        return;
      }

      if (action === 'edit-review') {
        article.querySelector('.review-edit-form').hidden = false;
        return;
      }
      if (action === 'cancel-review') {
        article.querySelector('.review-edit-form').hidden = true;
        return;
      }
      if (action === 'delete-review') {
        if (!window.confirm('Supprimer cet avis et ses commentaires, reactions et signalements ?')) return;
        pageError.textContent = '';
        try {
          const result = await apiRequest('delete_review', { reviewId: article.dataset.postId });
          await loadState();
          if (result.imageCleanupFailed) {
            message.textContent = 'L’avis a été supprimé, mais son image n’a pas pu être supprimée.';
            message.style.display = 'block';
          }
        } catch (error) {
          pageError.textContent = error.message;
        }
        return;
      }
      if (action === 'edit-comment') {
        const comment = button.closest('.comment');
        comment.querySelector('.comment-edit-form').hidden = false;
        comment.querySelector('.comment-edit-form input').focus();
        return;
      }
      if (action === 'cancel-comment') {
        button.closest('.comment').querySelector('.comment-edit-form').hidden = true;
        return;
      }
      if (action === 'delete-comment') {
        if (!window.confirm('Supprimer ce commentaire ?')) return;
        pageError.textContent = '';
        try {
          await apiRequest('delete_comment', {
            commentId: button.closest('.comment').dataset.commentId
          });
          await loadState();
        } catch (error) {
          pageError.textContent = error.message;
        }
        return;
      }
      if (action === 'comment') {
        article.querySelector('.comment-form input').focus();
        return;
      }
      if (action === 'report') {
        const post = state.posts.find(item => item.id === article.dataset.postId);
        if (post) openReportDialog(post);
        return;
      }

      pageError.textContent = '';
      try {
        await apiRequest('react', {
          reviewId: article.dataset.postId,
          type: action
        });
        await loadState();
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    blockedUsersContainer.addEventListener('click', async event => {
      const button = event.target.closest('[data-action="unblock-user"]');
      if (!button) return;
      pageError.textContent = '';
      try {
        await apiRequest('unblock_user', { userId: button.dataset.userId });
        await loadState();
        message.textContent = 'Cette personne a été débloquée.';
        message.style.display = 'block';
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    savedPostsContainer.addEventListener('click', async event => {
      const button = event.target.closest('[data-action="unsave-saved-review"]');
      if (!button) return;
      pageError.textContent = '';
      try {
        await apiRequest('unsave_review', { reviewId: button.dataset.reviewId });
        await loadState();
        message.textContent = 'Avis retiré de tes enregistrements.';
        message.style.display = 'block';
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    postsContainer.addEventListener('submit', async event => {
      const reviewForm = event.target.closest('.review-edit-form');
      const commentEditForm = event.target.closest('.comment-edit-form');
      const commentForm = event.target.closest('.comment-form');
      if (!reviewForm && !commentEditForm && !commentForm) return;
      event.preventDefault();
      pageError.textContent = '';
      try {
        if (reviewForm) {
          await apiRequest('update_review', {
            reviewId: reviewForm.closest('.post').dataset.postId,
            titre: reviewForm.elements.titre.value,
            note: reviewForm.elements.note.value,
            fraicheur: reviewForm.elements.fraicheur.value,
            commentaire: reviewForm.elements.commentaire.value
          });
        } else if (commentEditForm) {
          await apiRequest('update_comment', {
            commentId: commentEditForm.closest('.comment').dataset.commentId,
            texte: commentEditForm.elements.texte.value
          });
        } else {
          await apiRequest('add_comment', {
            reviewId: commentForm.closest('.post').dataset.postId,
            texte: commentForm.elements.commentaire.value
          });
        }
        await loadState();
      } catch (error) {
        pageError.textContent = error.message;
      }
    });

    async function initialize() {
      await loadState();
      try {
        const imported = await importLegacyData();
        if (imported) await loadState();
      } catch (error) {
        pageError.textContent = error.message;
      }
    }

    initialize().catch(error => {
      pageError.textContent = error.message;
    });
  </script>
</body>
</html>
