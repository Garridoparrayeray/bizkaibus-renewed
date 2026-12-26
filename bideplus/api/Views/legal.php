<?php
// Aviso legal, en los cuatro idiomas (claves legal.* de js/i18n.js). El autor y el contacto salen de
// api/Config/site.php; las apps, con la fuente, la licencia y el aviso de cada una, de las redes (api/Networks).
// El enlace de contacto sale dos veces: para ejercer los derechos y al final.
$aLegalSite = bideSite();
$sLegalAuthor = htmlspecialchars($aLegalSite['legal_name']);
$sLegalContactText = preg_replace('#^https?://(www\.)?|/$#', '', $aLegalSite['author_url']);
$sLegalContact = '<a href="' . htmlspecialchars($aLegalSite['author_url']) . '" target="_blank" rel="noopener noreferrer">'
    . htmlspecialchars($sLegalContactText) . '</a>';
// El castellano sale del mismo diccionario que los demás: escrito aquí aparte, se quedaba atrás.
$LegalText = fn(string $sKey): string => htmlspecialchars(\Core\Lang::t($sKey, 'es'), ENT_NOQUOTES);
?>
    <dialog id="legal-panel" class="legal-panel">
        <button id="legal-close" class="btn-icon legal-close" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
            <?= BIDE_ICONS['close'] ?>
        </button>
        <h3 data-i18n="legal.title"><?= $LegalText('legal.title') ?></h3>
        <p data-i18n="legal.intro"><?= $LegalText('legal.intro') ?></p>
        <p><strong data-i18n="legal.ipTitle"><?= $LegalText('legal.ipTitle') ?></strong> © 2026 <?= $sLegalAuthor ?>. <span data-i18n="legal.ip"><?= $LegalText('legal.ip') ?></span></p>
        <p><strong data-i18n="legal.ownerTitle"><?= $LegalText('legal.ownerTitle') ?></strong> <?= $sLegalAuthor ?>. <span data-i18n="legal.owner"><?= $LegalText('legal.owner') ?></span> <span data-i18n="net.apps"><?= htmlspecialchars(\Core\Lang::t('net.apps', 'es')) ?></span> <span data-i18n="legal.ownerApps"><?= $LegalText('legal.ownerApps') ?></span></p>
        <p><strong data-i18n="legal.statsTitle"><?= $LegalText('legal.statsTitle') ?></strong> <span data-i18n="legal.stats"><?= $LegalText('legal.stats') ?></span></p>
        <p><strong data-i18n="legal.hostingTitle"><?= $LegalText('legal.hostingTitle') ?></strong> <span data-i18n="legal.hosting"><?= $LegalText('legal.hosting') ?></span></p>
        <p><strong data-i18n="legal.cookiesTitle"><?= $LegalText('legal.cookiesTitle') ?></strong> <span data-i18n="legal.cookies"><?= $LegalText('legal.cookies') ?></span></p>
        <p><strong data-i18n="legal.locationTitle"><?= $LegalText('legal.locationTitle') ?></strong> <span data-i18n="legal.location"><?= $LegalText('legal.location') ?></span></p>
        <p><strong data-i18n="legal.notificationsTitle"><?= $LegalText('legal.notificationsTitle') ?></strong> <span data-i18n="legal.notifications"><?= $LegalText('legal.notifications') ?></span></p>
        <p data-i18n="legal.notificationsArrivals"><?= $LegalText('legal.notificationsArrivals') ?></p>
        <p data-i18n="legal.notificationsIncidents"><?= $LegalText('legal.notificationsIncidents') ?></p>
        <p data-i18n="legal.notificationsUpdates"><?= $LegalText('legal.notificationsUpdates') ?></p>
        <p data-i18n="legal.notificationsStore"><?= $LegalText('legal.notificationsStore') ?></p>
        <p><strong data-i18n="legal.feedbackTitle"><?= $LegalText('legal.feedbackTitle') ?></strong> <span data-i18n="legal.feedback"><?= $LegalText('legal.feedback') ?></span></p>
        <p><strong data-i18n="legal.offlineTitle"><?= $LegalText('legal.offlineTitle') ?></strong> <span data-i18n="legal.offline"><?= $LegalText('legal.offline') ?></span></p>
        <p><strong data-i18n="legal.basesTitle"><?= $LegalText('legal.basesTitle') ?></strong> <span data-i18n="legal.bases"><?= $LegalText('legal.bases') ?></span></p>
        <p><strong data-i18n="legal.transfersTitle"><?= $LegalText('legal.transfersTitle') ?></strong> <span data-i18n="legal.transfers"><?= $LegalText('legal.transfers') ?></span></p>
        <p><strong data-i18n="legal.rightsTitle"><?= $LegalText('legal.rightsTitle') ?></strong> <span data-i18n="legal.rights"><?= $LegalText('legal.rights') ?></span> <?= $sLegalContact ?></p>
        <p data-i18n="legal.rightsErase"><?= $LegalText('legal.rightsErase') ?></p>
        <p><strong data-i18n="legal.sourcesTitle"><?= $LegalText('legal.sourcesTitle') ?></strong> <span data-i18n="legal.sources"><?= $LegalText('legal.sources') ?></span></p>
        <?= bideSourceList(true) ?>
        <p><strong data-i18n="legal.mapsTitle"><?= $LegalText('legal.mapsTitle') ?></strong> © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>. <span data-i18n="legal.maps"><?= $LegalText('legal.maps') ?></span></p>
        <p data-i18n="legal.disclaimer"><?= $LegalText('legal.disclaimer') ?></p>
        <p><strong data-i18n="legal.contactTitle"><?= $LegalText('legal.contactTitle') ?></strong> <?= $sLegalContact ?></p>
    </dialog>
