<?php
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$wateringEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['type'] ?? '') === 'watering'));
$plannedEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['status'] ?? '') === 'planned'));
$completedEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['status'] ?? '') === 'completed'));
$selectedDateEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['date'] ?? '') === $calendarSelectedDate));
$plantationName = (string) ($plantation['nom'] ?? 'Plantation');
?>
<main class="plantation-calendar calendar-full-page" aria-labelledby="calendar-page-title">
    <header class="calendar-full-hero">
        <div>
            <p class="eyebrow">Espace de culture · <?= $e($plantationName) ?></p>
            <h1 id="calendar-page-title">Mon calendrier agricole</h1>
            <p>Planifiez les soins, consultez les suivis et gardez le rythme de votre plantation.</p>
        </div>
        <a class="calendar-full-back" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>">Retour à la plantation</a>
    </header>

    <nav class="calendar-full-tabs" aria-label="Sections du calendrier">
        <a href="#calendar-month-view" class="is-active" aria-current="location" data-calendar-section-tab>Calendrier mensuel</a>
        <a href="#calendar-day-view" data-calendar-section-tab>Événements du jour</a>
        <a href="#calendar-frequency" data-calendar-section-tab>Fréquence d’arrosage</a>
        <a href="#calendar-statistics" data-calendar-section-tab>Statistiques</a>
    </nav>

    <?php if (is_string($calendarError ?? null) && $calendarError !== ''): ?>
        <p class="calendar-feedback-error" role="alert"><?= $e($calendarError) ?></p>
    <?php endif; ?>
    <?php if (!empty($flash)): ?><div class="flash flash-success" role="status"><?= $e($flash) ?></div><?php endif; ?>

    <section id="calendar-month-view" class="calendar-full-main-section" aria-label="Calendrier mensuel et planification">
        <?php require __DIR__ . '/calendar.php'; ?>
    </section>

    <section class="calendar-full-info-grid">
        <article class="calendar-full-info-card" id="calendar-frequency">
            <p class="eyebrow">Rythme des soins</p>
            <h2>Fréquence d’arrosage</h2>
            <p>Créez une activité d’arrosage et activez la répétition hebdomadaire pour choisir les jours à afficher et enregistrer dans votre calendrier.</p>
            <a href="#plantation-calendar" class="calendar-info-action" data-calendar-open-create>Planifier un arrosage <span aria-hidden="true">→</span></a>
        </article>
        <article class="calendar-full-info-card" id="calendar-statistics">
            <p class="eyebrow">Données enregistrées · <?= $e($calendarMonth->format('m/Y')) ?></p>
            <h2>Statistiques du mois</h2>
            <div class="calendar-statistics-grid">
                <div><strong><?= count($calendarEvents) ?></strong><span>Événements</span></div>
                <div><strong><?= count($wateringEvents) ?></strong><span>Arrosages</span></div>
                <div><strong><?= count($plannedEvents) ?></strong><span>À venir</span></div>
                <div><strong><?= count($completedEvents) ?></strong><span>Terminés</span></div>
            </div>
            <p class="calendar-statistics-note">Ces chiffres sont calculés depuis les suivis et activités de cette plantation enregistrés dans MySQL pour le mois affiché.</p>
        </article>
    </section>

    <p class="calendar-full-day-note">La liste des événements du jour se met à jour quand vous sélectionnez une date dans le calendrier mensuel.</p>
</main>
