<?php
if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}
$cultures = ['cereales' => 'Céréales', 'legumes' => 'Légumes', 'fruits' => 'Fruits', 'autre' => 'Autre'];
$irrigations = [
    'goutte-a-goutte' => 'Goutte-à-goutte',
    'aspersion' => 'Aspersion',
    'gravitaire' => 'Gravitaire',
    'autre' => 'Autre',
];
$parcelCount = count($parcelles);
$totalArea = array_sum(array_map(
    static fn (array $parcelle): float => (float) $parcelle['superficie_ha'],
    $parcelles
));
$cultureCount = count(array_unique(array_column($parcelles, 'culture')));
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= agriloop_escape($title) ?> | Agriloop</title>
  <link rel="stylesheet" href="/agriloop/views/frontoffice/template.css?v=20261222g">
</head>
<body>
  <div class="app-shell">
    <header class="portal-header">
      <a class="brand" href="/agriloop/index.php?route=parcelles" aria-label="AgriLoop, accueil">
        <img class="brand-mark" src="/agriloop/views/frontoffice/assets/agriloop-mark.svg?v=20261222d" alt=""><span>AgriLoop</span>
      </a>
      <nav class="portal-nav" aria-label="Navigation du projet">
        <a href="/agriloop/index.php?route=parcelles" aria-current="page">Mes parcelles</a>
        <a href="/agriloop/index.php?route=parcelle.create">Ajouter une parcelle</a>
        <a href="/agriloop/index.php?route=consommations">Consommation d’eau</a>
      </nav>
    </header>
    <aside class="sidebar">
      <p class="sidebar-label">ESPACE AGRICOLE</p>
      <nav class="main-nav" aria-label="Navigation principale">
        <a href="/agriloop/index.php?route=parcelles" aria-current="page"><span class="nav-icon" aria-hidden="true">▦</span>Mes parcelles</a>
        <a href="/agriloop/index.php?route=parcelle.create"><span class="nav-icon" aria-hidden="true">＋</span>Ajouter une parcelle</a>
        <a href="/agriloop/index.php?route=consommations"><span class="nav-icon" aria-hidden="true">◒</span>Consommation d’eau</a>
      </nav>
      <figure class="sidebar-illustration" aria-hidden="true">
        <img src="/agriloop/views/frontoffice/assets/farmer-harvest.svg" alt="">
      </figure>
      <div class="sidebar-footer">Agriculture durable</div>
    </aside>
    <main class="app-main page-parcelles">
      <section class="hero">
        <div class="hero-copy">
          <p class="hero-kicker">Votre espace agricole</p>
          <h1><?= agriloop_escape($title) ?></h1>
          <p class="hero-subtitle">Une vision claire de vos terres, de vos cultures et de leurs besoins en eau.</p>
        </div>
      </section>
      <div class="page-panel">
        <?php if (is_string($flashMessage)): ?>
          <div class="notice notice-success" role="status"><?= agriloop_escape($flashMessage) ?></div>
        <?php endif; ?>
        <div class="page-heading">
          <div class="page-heading-copy">
            <p class="section-eyebrow">TABLEAU DE CULTURE</p>
            <h2>Votre exploitation, en équilibre.</h2>
            <p>Suivez les surfaces et gardez chaque parcelle productive.</p>
          </div>
          <a class="button-link" href="/agriloop/index.php?route=parcelle.create"><span aria-hidden="true">＋</span>Ajouter une parcelle</a>
        </div>
        <section class="overview-stats" aria-label="Résumé de l’exploitation">
          <article class="stat-card">
            <span class="stat-icon stat-icon--parcels" aria-hidden="true">▦</span>
            <div class="stat-copy">
              <span class="stat-label">Parcelles suivies</span>
              <strong><?= $parcelCount ?></strong>
              <span class="stat-detail">sur votre exploitation</span>
            </div>
          </article>
          <article class="stat-card">
            <span class="stat-icon stat-icon--area" aria-hidden="true">⌁</span>
            <div class="stat-copy">
              <span class="stat-label">Surface cultivée</span>
              <strong><?= agriloop_escape(number_format($totalArea, 2, ',', "\u{202F}")) ?><small>ha</small></strong>
              <span class="stat-detail">au total</span>
            </div>
          </article>
          <article class="stat-card">
            <span class="stat-icon stat-icon--cultures" aria-hidden="true">✳</span>
            <div class="stat-copy">
              <span class="stat-label">Cultures représentées</span>
              <strong><?= $cultureCount ?></strong>
              <span class="stat-detail"><?= $cultureCount === 1 ? 'type de culture' : 'types de cultures' ?></span>
            </div>
          </article>
        </section>
        <section class="content-card parcel-list">
          <div class="card-heading">
            <div>
              <h2>Toutes vos parcelles</h2>
              <p>Informations et actions de suivi.</p>
            </div>
            <span class="card-count"><?= $parcelCount ?> <?= $parcelCount === 1 ? 'parcelle' : 'parcelles' ?></span>
          </div>
          <?php if ($parcelles === []): ?>
            <p class="empty-state">Aucune parcelle enregistrée.</p>
          <?php else: ?>
          <div class="table-wrap">
            <table class="parcel-table">
          <thead>
            <tr><th>Nom</th><th>Culture</th><th>Superficie (ha)</th><th>Localisation</th><th>Irrigation</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($parcelles as $parcelle): ?>
              <tr>
                <td data-label="Nom"><strong class="parcel-name"><?= agriloop_escape($parcelle['nom']) ?></strong></td>
                <td data-label="Culture"><span class="culture-tag"><?= agriloop_escape($cultures[$parcelle['culture']] ?? $parcelle['culture']) ?></span></td>
                <td data-label="Superficie"><?= agriloop_escape(number_format((float) $parcelle['superficie_ha'], 2, ',', "\u{202F}")) ?> <span class="cell-unit">ha</span></td>
                <td data-label="Localisation"><?= agriloop_escape($parcelle['localisation']) ?></td>
                <td data-label="Irrigation"><span class="irrigation-tag"><?= agriloop_escape($irrigations[$parcelle['mode_irrigation']] ?? $parcelle['mode_irrigation']) ?></span></td>
                <td class="table-actions" data-label="Actions" aria-label="Actions pour la parcelle <?= agriloop_escape($parcelle['nom']) ?>">
                  <a class="table-action" href="/agriloop/index.php?route=parcelle.edit&amp;id=<?= (int) $parcelle['id'] ?>">Modifier</a>
                  <a class="table-action table-action--water" aria-label="Saisir une consommation d’eau pour <?= agriloop_escape($parcelle['nom']) ?>" href="/agriloop/index.php?route=consommations&amp;parcelle_id=<?= (int) $parcelle['id'] ?>">Eau</a>
                  <form action="/agriloop/index.php?route=parcelle.delete&amp;id=<?= (int) $parcelle['id'] ?>" method="post">
                    <input type="hidden" name="_csrf_token" value="<?= agriloop_escape($csrfToken) ?>">
                    <button class="table-action table-action--delete link-button" type="submit" aria-label="Supprimer la parcelle <?= agriloop_escape($parcelle['nom']) ?>"><span class="visually-hidden">Supprimer</span></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
            </table>
          </div>
          <p class="form-help">Supprimer une parcelle supprime également ses consommations d’eau.</p>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
