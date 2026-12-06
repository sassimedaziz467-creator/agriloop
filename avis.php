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
        <label for="image">Ajouter une image (facultatif, JPG/PNG/WEBP, 5 Mo maximum)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="actions">
        <button type="submit">Envoyer</button>
      </div>
      <p class="message" id="message" role="status"></p>
    </form>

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
    let state = null;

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
        : 'Connectez-vous pour publier, commenter, voter ou signaler. <a href="views/frontoffice/login.php">Se connecter</a>';
      form.querySelectorAll('input, select, textarea, button').forEach(control => {
        control.disabled = !state.authenticated;
      });
      renderPosts(state.posts);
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
            <button type="button" class="post-action report" data-action="report" ${state.authenticated ? '' : 'disabled'}>Signaler</button>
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

    form.addEventListener('submit', async event => {
      event.preventDefault();
      pageError.textContent = '';
      message.style.display = 'none';
      try {
        const reviewData = new FormData();
        reviewData.set('offerId', form.elements.offre.value);
        reviewData.set('titre', form.elements.titre.value);
        reviewData.set('note', form.elements.note.value);
        reviewData.set('fraicheur', form.elements.fraicheur.value);
        reviewData.set('commentaire', form.elements.commentaire.value);
        const image = form.elements.image.files[0];
        if (image) reviewData.set('image', image);
        await apiRequest('create_review', reviewData);
        form.reset();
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
        window.location.href = `signalement.php?avis=${encodeURIComponent(article.dataset.postId)}`;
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
