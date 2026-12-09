<?php $currentPage = $currentPage ?? ''; $exploreActive = in_array($currentPage, ['carte', 'decouvrir', 'comparer'], true); ?>
<header class="site-header">
  <nav class="navbar navbar-expand-xl">
    <div class="container">
      <a class="navbar-brand brand" href="<?= e(url(['page' => 'tounes'])) ?>" aria-label="Taam Bledi">
        <img class="brand-logo" src="<?= FO_URL ?>assets/img/taam-bledi-logo.png" alt="Taam Bledi">
      </a>

      <!-- Tools: search, language, theme, notifications, profile -->
      <div class="tb-tools order-xl-last ms-auto me-2">
        <button type="button" class="tb-tool" id="tbSearchBtn" data-i18n-title="search.open" title="Rechercher" aria-label="Rechercher">
          <i class="bi bi-search"></i>
        </button>

        <div class="dropdown">
          <button type="button" class="tb-tool tb-lang-btn" data-bs-toggle="dropdown" aria-expanded="false"
                  data-i18n-title="lang.label" title="Langue" aria-label="Langue">
            <i class="bi bi-translate"></i><span id="tbLangCode">FR</span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end tb-menu" id="tbLangMenu">
            <li><button type="button" class="dropdown-item" data-lang="ar">🇹🇳 العربية</button></li>
            <li><button type="button" class="dropdown-item" data-lang="fr">🇫🇷 Français</button></li>
            <li><button type="button" class="dropdown-item" data-lang="en">🇬🇧 English</button></li>
          </ul>
        </div>

        <button type="button" class="tb-tool" id="tbThemeBtn" data-i18n-title="theme.toggle" title="Mode sombre" aria-label="Mode sombre">
          <i class="bi bi-moon-stars" id="tbThemeIcon"></i>
        </button>

        <div class="dropdown">
          <button type="button" class="tb-tool tb-bell" id="tbBellBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                  aria-expanded="false" data-i18n-title="notif.title" title="Notifications" aria-label="Notifications">
            <i class="bi bi-bell"></i><span class="tb-dot d-none" id="tbBellCount">0</span>
          </button>
          <div class="dropdown-menu dropdown-menu-end tb-menu tb-notif" id="tbNotifMenu"></div>
        </div>

        <?php if (!empty($_SESSION['user_id'])): ?>
          <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a class="tb-tool" href="<?= e(admin_url(['page' => 'dashboard'])) ?>" title="Back-office" aria-label="Back-office"><i class="bi bi-speedometer2"></i></a>
          <?php endif; ?>
          <span class="small fw-semibold d-none d-md-inline"><?= e(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))) ?></span>
          <form method="post" action="<?= e(url(['page' => 'deconnexion'])) ?>" class="d-inline m-0">
            <?= csrf_field() ?>
            <button type="submit" class="tb-tool" title="Déconnexion" aria-label="Déconnexion"><i class="bi bi-box-arrow-right"></i></button>
          </form>
        <?php else: ?>
          <a class="tb-tool" href="<?= e(url(['page' => 'connexion'])) ?>" title="Connexion" aria-label="Connexion"><i class="bi bi-box-arrow-in-right"></i></a>
        <?php endif; ?>

        <a class="tb-profile" href="<?= e(url(['page' => 'profil'])) ?>" data-i18n-title="nav.profil" title="Mon profil">
          <i class="bi bi-person-circle"></i>
          <span class="tb-points"><span id="tbPoints">0</span> <small data-i18n="common.pts">pts</small></span>
        </a>
      </div>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
              data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
        <i class="bi bi-list fs-2" style="color: var(--green-900)"></i>
      </button>

      <div class="collapse navbar-collapse justify-content-end" id="mainNav">
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'tounes' ? 'active' : '' ?>"
               href="<?= e(url(['page' => 'tounes'])) ?>">Tunisie2050</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'cultures' ? 'active' : '' ?>"
               href="<?= e(url(['page' => 'cultures'])) ?>" data-i18n="nav.cultures">Cultures menacées</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= $exploreActive ? 'active' : '' ?>" href="#" role="button"
               data-bs-toggle="dropdown" aria-expanded="false" data-i18n="nav.explore">Explorer</a>
            <ul class="dropdown-menu tb-menu">
              <li><a class="dropdown-item" href="<?= e(url(['page' => 'carte'])) ?>"><i class="bi bi-map"></i> <span data-i18n="nav.carte">Carte interactive</span></a></li>
              <li><a class="dropdown-item" href="<?= e(url(['page' => 'decouvrir'])) ?>"><i class="bi bi-flower2"></i> <span data-i18n="nav.decouvrir">Découvrir les cultures</span></a></li>
              <li><a class="dropdown-item" href="<?= e(url(['page' => 'comparer'])) ?>"><i class="bi bi-thermometer-sun"></i> <span data-i18n="nav.comparer">Avant · Aujourd'hui · 2050</span></a></li>
            </ul>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentPage === 'missions' ? 'active' : '' ?>"
               href="<?= e(url(['page' => 'missions'])) ?>" data-i18n="nav.missions">Missions</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</header>
