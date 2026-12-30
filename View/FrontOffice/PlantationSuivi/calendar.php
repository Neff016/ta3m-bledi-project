<?php
$calendarMonth = $calendarMonth ?? new DateTimeImmutable('first day of this month');
$calendarEvents = $calendarEvents ?? [];
$wateringEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['type'] ?? '') === 'watering'));
$plannedEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['status'] ?? '') === 'planned'));
$completedEvents = array_values(array_filter($calendarEvents, static fn(array $event): bool => ($event['status'] ?? '') === 'completed'));
$calendarAvailable = $calendarAvailable ?? false;
$calendarTimeAvailable = $calendarTimeAvailable ?? false;
$calendarSelectedDate = $calendarSelectedDate ?? $calendarMonth->format('Y-m-d');
$calendarToday = (new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis')))->format('Y-m-d');
$calendarTodayMonth = substr($calendarToday, 0, 7);
$calendarIsToday = $calendarSelectedDate === $calendarToday;
$calendarNow = new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis'));
$nextWatering = $nextWatering ?? null;
$calendarStart = $calendarMonth->modify('first day of this month');
$calendarEnd = $calendarMonth->modify('last day of this month');
$calendarFirstWeekday = (int) $calendarStart->format('N');
$calendarDaysInMonth = (int) $calendarEnd->format('j');
$calendarMonths = [
    1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
    5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
    9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
];
$calendarLabel = ucfirst($calendarMonths[(int) $calendarMonth->format('n')]) . ' ' . $calendarMonth->format('Y');
$calendarPrevious = $calendarMonth->modify('-1 month')->format('Y-m');
$calendarNext = $calendarMonth->modify('+1 month')->format('Y-m');
$calendarEventsByDate = [];
foreach ($calendarEvents as $event) {
    $calendarEventsByDate[$event['date']][] = $event;
}
$calendarAction = $entryPoint . '?action=';
?>
<section class="plantation-calendar detail-panel agriculture-calendar agriculture-calendar-expanded" id="plantation-calendar" aria-labelledby="calendar-title">
    <nav class="calendar-full-tabs" aria-label="Sections du calendrier">
        <a href="#calendar-month-grid" class="is-active" aria-current="location" data-calendar-section-tab>Calendrier</a>
        <a href="#calendar-planification" data-calendar-section-tab>Planification</a>
        <a href="#calendar-frequency" data-calendar-section-tab>Fréquence</a>
        <a href="#calendar-day-view" data-calendar-section-tab>Activités</a>
    </nav>
    <div class="agriculture-calendar-heading">
        <div>
            <p class="eyebrow">🌱 Organisation de la plantation</p>
            <h2 id="calendar-title">Calendrier agricole intelligent</h2>
        </div>
        <span class="calendar-crop-badge">🌱 <?= $e($plantation['varieteNom'] ?: $plantation['nom']) ?></span>
        <nav class="calendar-month-navigation" aria-label="Navigation du calendrier">
            <a href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>&amp;calendar_month=<?= $e($calendarPrevious) ?>#plantation-calendar" aria-label="Mois précédent">‹</a>
            <strong><?= $e($calendarLabel) ?></strong>
            <a href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>&amp;calendar_month=<?= $e($calendarNext) ?>#plantation-calendar" aria-label="Mois suivant">›</a>
            <a class="calendar-today-button" href="<?= $entryPoint ?>?action=plantation_show&amp;id=<?= (int) $plantation['idPlantation'] ?>&amp;calendar_month=<?= $e($calendarTodayMonth) ?>&amp;calendar_date=<?= $e($calendarToday) ?>#plantation-calendar">Aujourd’hui</a>
        </nav>
    </div>

    <div class="calendar-legend" aria-label="Légende">
        <span><i class="calendar-dot calendar-dot-planting"></i> Plantation</span>
        <span><i class="calendar-dot calendar-dot-followup"></i> Suivi</span>
        <span><i class="calendar-dot calendar-dot-watering"></i> Arrosage</span>
        <span><i class="calendar-dot calendar-dot-planned"></i> Activité prévue</span>
    </div>

    <div class="calendar-month-grid" id="calendar-month-grid" data-calendar-month-grid>
        <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $weekday): ?>
            <span class="calendar-weekday"><?= $weekday ?></span>
        <?php endforeach; ?>
        <?php for ($blank = 1; $blank < $calendarFirstWeekday; $blank++): ?><span class="calendar-empty-day" aria-hidden="true"></span><?php endfor; ?>
        <?php for ($day = 1; $day <= $calendarDaysInMonth; $day++): ?>
            <?php
            $date = $calendarMonth->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $dayEvents = $calendarEventsByDate[$date] ?? [];
            $hasPlanting = $date === substr((string) $plantation['dateCreation'], 0, 10);
            $types = array_column($dayEvents, 'type');
            $dayTitle = $hasPlanting ? '🌱 ' : '';
            $dayTitle .= in_array('followup', $types, true) ? '📅 ' : '';
            $dayTitle .= in_array('watering', $types, true) ? '💧 ' : '';
            $dayTitle .= in_array('observation', $types, true) ? '📅' : '';
            $hasPlanned = in_array('watering', $types, true) || in_array('observation', $types, true);
            ?>
            <button type="button" class="calendar-day<?= $date === $calendarSelectedDate ? ' is-selected' : '' ?><?= $date === $calendarToday ? ' is-today' : '' ?><?= $hasPlanting ? ' has-planting' : '' ?><?= in_array('followup', $types, true) ? ' has-followup' : '' ?><?= in_array('watering', $types, true) ? ' has-watering' : '' ?><?= $hasPlanned ? ' has-planned' : '' ?>" data-calendar-day="<?= $e($date) ?>" aria-pressed="<?= $date === $calendarSelectedDate ? 'true' : 'false' ?>"<?= $date === $calendarToday ? ' aria-current="date"' : '' ?>>
                <span><?= $day ?></span>
                <?php if ($dayTitle !== ''): ?><small aria-label="<?= $e(trim($dayTitle)) ?>"><?= $e(trim($dayTitle)) ?></small><?php endif; ?>
                <?php if ($dayEvents): ?><small class="calendar-event-count"><?= count($dayEvents) ?> événement(s)</small><?php endif; ?>
            </button>
        <?php endfor; ?>
    </div>

    <section class="calendar-selected-events" id="calendar-day-view" aria-live="polite">
        <h3 data-calendar-selected-title data-calendar-today="<?= $e($calendarToday) ?>" data-calendar-is-today-label="Activités d’aujourd’hui · <?= $e($calendarToday) ?>">Activités <?= $calendarIsToday ? 'd’aujourd’hui · ' : 'du ' ?><?= $e($calendarSelectedDate) ?></h3>
        <div data-calendar-events-list>
            <?php foreach ($calendarEvents as $event): ?>
                <?php
                $eventDate = (string) $event['date'];
                $isOverdue = $event['status'] === 'planned' && $eventDate < $calendarToday;
                $eventStatus = $isOverdue ? 'En retard' : match ($event['status']) {
                    'completed' => 'Terminée',
                    'cancelled' => 'Annulée',
                    default => 'Prévue',
                };
                $eventStatusClass = $isOverdue ? 'overdue' : (string) $event['status'];
                $eventIcon = match ($event['type']) {
                    'watering' => '💧',
                    'followup' => '🌱',
                    default => '📅',
                };
                ?>
                <article class="calendar-event-card calendar-event-<?= $e($event['type']) ?> calendar-event-status-<?= $e($eventStatusClass) ?>" data-calendar-event data-event-date="<?= $e($eventDate) ?>"<?= $eventDate !== $calendarSelectedDate ? ' hidden' : '' ?>>
                    <div class="calendar-event-summary">
                        <span class="calendar-event-icon" aria-hidden="true"><?= $eventIcon ?></span>
                        <div>
                            <strong><?= $e($event['title']) ?></strong>
                            <small><?= $e($eventDate) ?> · <?= $e($eventStatus) ?><?= !empty($event['time']) ? ' · ' . $e($event['time']) : '' ?></small>
                            <?php if ($event['details'] !== ''): ?><p><?= nl2br($e($event['details'])) ?></p><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($calendarAvailable && $event['status'] === 'planned' && in_array($event['type'], ['watering', 'observation'], true)): ?>
                        <details class="calendar-event-edit">
                            <summary>Modifier</summary>
                            <form method="post" action="<?= $calendarAction ?>calendar_activity_update" data-validated-form>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                <input type="hidden" name="plantation_id" value="<?= (int) $plantation['idPlantation'] ?>">
                                <input type="hidden" name="calendar_month" value="<?= $e($calendarMonth->format('Y-m')) ?>">
                                <label>Type
                                    <select name="activity_type" required>
                                        <option value="watering"<?= $event['type'] === 'watering' ? ' selected' : '' ?>>💧 Arrosage prévu</option>
                                        <option value="observation"<?= $event['type'] === 'observation' ? ' selected' : '' ?>>📅 Observation prévue</option>
                                    </select>
                                </label>
                                <label>Date <input type="date" name="planned_date" value="<?= $e($eventDate) ?>" min="<?= $e($plantation['dateCreation']) ?>" required></label>
                                <label>Heure <input type="time" name="planned_time" value="<?= $e($event['time'] ?? '08:00') ?>" required></label>
                                <label>Note <input type="text" name="note" maxlength="500" value="<?= $e($event['details']) ?>"></label>
                                <button type="submit" class="button button-light">Enregistrer la modification</button>
                            </form>
                        </details>
                        <div class="calendar-event-actions">
                            <form method="post" action="<?= $calendarAction ?>calendar_activity_complete">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                <input type="hidden" name="plantation_id" value="<?= (int) $plantation['idPlantation'] ?>">
                                <input type="hidden" name="calendar_month" value="<?= $e($calendarMonth->format('Y-m')) ?>">
                                <button type="submit" class="button button-light">Terminer</button>
                            </form>
                            <form method="post" action="<?= $calendarAction ?>calendar_activity_cancel" data-confirm="Annuler cette activité prévue ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                <input type="hidden" name="plantation_id" value="<?= (int) $plantation['idPlantation'] ?>">
                                <input type="hidden" name="calendar_month" value="<?= $e($calendarMonth->format('Y-m')) ?>">
                                <button type="submit" class="button button-danger">Annuler</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <p data-calendar-no-events data-calendar-empty-today="Aucune activité prévue aujourd’hui." data-calendar-empty-date="Aucune activité enregistrée pour cette date."<?= !empty($calendarEventsByDate[$calendarSelectedDate]) ? ' hidden' : '' ?>><?= $calendarIsToday ? 'Aucune activité prévue aujourd’hui.' : 'Aucune activité enregistrée pour cette date.' ?></p>
        </div>
    </section>

    <?php if ($calendarAvailable): ?>
        <details class="calendar-create-panel" id="calendar-planification" data-calendar-create-panel>
            <summary>＋ Planifier une activité</summary>
            <form method="post" action="<?= $calendarAction ?>calendar_activity_create" data-calendar-planning-form novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="plantation_id" value="<?= (int) $plantation['idPlantation'] ?>">
                <input type="hidden" name="calendar_month" value="<?= $e($calendarMonth->format('Y-m')) ?>">
                <input type="hidden" name="calendar_date" value="<?= $e($calendarSelectedDate) ?>">
                <ol class="calendar-planning-steps" aria-label="Étapes de planification"><li class="is-current"><span>1</span> Activité</li><li><span>2</span> Date et heure</li><li><span>3</span> Fréquence</li><li><span>4</span> Instructions</li></ol>
                <section class="calendar-form-step" aria-labelledby="calendar-step-activity"><h4 id="calendar-step-activity">1. Que souhaitez-vous faire ?</h4>
                    <div class="calendar-activity-choices">
                        <label class="calendar-activity-choice"><input type="radio" name="activity_type" value="watering" required checked><span class="calendar-choice-icon"><i class="bi bi-droplet-fill" aria-hidden="true"></i></span><strong>Arroser ma plantation</strong><small>Planifier un arrosage</small></label>
                        <label class="calendar-activity-choice"><input type="radio" name="activity_type" value="observation" required><span class="calendar-choice-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span><strong>Suivre sa croissance</strong><small>Programmer un contrôle</small></label>
                    </div>
                    <p class="calendar-field-error" data-error-for="activity_type" aria-live="polite"></p>
                </section>
                <section class="calendar-form-step" aria-labelledby="calendar-step-when"><h4 id="calendar-step-when">2. Quand souhaitez-vous le faire ?</h4>
                    <div class="calendar-form-fields-row">
                        <label>Date choisie<input type="date" name="planned_date" min="<?= $e($plantation['dateCreation']) ?>" value="<?= $e($calendarSelectedDate) ?>" data-calendar-start-date required><small>La date sélectionnée dans le calendrier est reprise automatiquement.</small><span class="calendar-field-error" data-error-for="planned_date"></span></label>
                        <label>Heure souhaitée<input type="time" name="planned_time" value="08:00" required><span class="calendar-field-error" data-error-for="planned_time"></span></label>
                    </div>
                </section>
                <section class="calendar-form-step" aria-labelledby="calendar-step-frequency"><h4 id="calendar-step-frequency">3. À quelle fréquence ?</h4>
                    <div class="calendar-frequency-choices">
                        <label><input type="radio" name="repeat_frequency" value="once" checked><span>Une seule fois</span></label>
                        <label><input type="radio" name="repeat_frequency" value="daily"><span>Tous les jours</span></label>
                        <label><input type="radio" name="repeat_frequency" value="weekly"><span>Certains jours de la semaine</span></label>
                    </div>
                    <div class="calendar-repeat-options" data-calendar-repeat-fields hidden>
                        <fieldset data-calendar-weekday-fields hidden><legend>Choisissez les jours</legend>
                            <?php foreach (['1' => 'Lun', '2' => 'Mar', '3' => 'Mer', '4' => 'Jeu', '5' => 'Ven', '6' => 'Sam', '7' => 'Dim'] as $weekdayValue => $weekdayLabel): ?>
                                <label class="calendar-weekday-pill"><input type="checkbox" name="repeat_days[]" value="<?= $weekdayValue ?>"><span><?= $weekdayLabel ?></span></label>
                            <?php endforeach; ?>
                        </fieldset>
                        <label class="calendar-repeat-until-label">Jusqu’au <input type="date" name="repeat_until" min="<?= $e($calendarSelectedDate) ?>" value="<?= $e($calendarSelectedDate) ?>" data-calendar-repeat-until required><span class="calendar-field-error" data-error-for="repeat_until"></span></label>
                    </div>
                    <p class="calendar-frequency-preview" data-calendar-frequency-preview>1 activité prévue.</p>
                    <p class="calendar-field-error" data-error-for="repeat_days" aria-live="polite"></p>
                </section>
                <section class="calendar-form-step" aria-labelledby="calendar-step-note"><h4 id="calendar-step-note">4. Instructions supplémentaires <small>(facultatif)</small></h4>
                    <label class="calendar-note-label">Note pour cette activité<textarea name="note" maxlength="500" rows="3" data-calendar-note-input placeholder="Ex. Arroser doucement autour des racines."></textarea><span class="calendar-note-help" data-calendar-note-help>Indiquez une quantité d’eau ou une observation utile pour cette plantation.</span><span class="calendar-field-error" data-error-for="note"></span></label>
                </section>
                <aside class="calendar-plan-summary" aria-live="polite"><strong>Récapitulatif</strong><p data-calendar-plan-summary></p></aside>
                <p class="calendar-form-error" data-calendar-form-error role="alert" hidden></p>
                <?php if (!$calendarTimeAvailable): ?><p class="calendar-migration-notice" role="status">L’enregistrement de l’heure sera activé après l’exécution de la migration non destructive SQL/plantation_activities_add_planned_time.sql.</p><?php endif; ?>
                <div class="calendar-form-actions"><button type="submit" class="calendar-confirm-button"<?= $calendarTimeAvailable ? '' : ' disabled' ?>>Confirmer la planification</button><button type="button" class="calendar-cancel-button" data-calendar-cancel>Annuler</button></div>
            </form>
        </details>
    <?php else: ?>
        <p class="calendar-schema-notice" role="status">La planification sera disponible après l’import du script SQL <code>SQL/plantation_activities.sql</code>. Les dates de plantation et suivis existants restent consultables.</p>
    <?php endif; ?>

    <div class="calendar-quick-actions" aria-label="Actions rapides">
        <a href="#calendar-planification" data-calendar-open-create><span aria-hidden="true">💧</span> Planifier un arrosage <span aria-hidden="true">＋</span></a>
        <a href="<?= $entryPoint ?>?action=suivi_create&amp;plantation=<?= (int) $plantation['idPlantation'] ?>"><span aria-hidden="true">🌱</span> Programmer un suivi de croissance <span aria-hidden="true">＋</span></a>
        <a href="#calendar-day-view"><span aria-hidden="true">▣</span> Gérer les activités <span aria-hidden="true">›</span></a>
    </div>

    <section class="calendar-full-info-grid" aria-label="Fréquence et statistiques mensuelles">
        <article class="calendar-full-info-card" id="calendar-frequency">
            <p class="eyebrow">Rythme des soins</p>
            <h3>Fréquence des arrosages</h3>
            <p>Choisissez une répétition hebdomadaire et les jours à planifier.</p>
            <?php if ($nextWatering && $nextWatering['repeatDays'] !== ''): ?><p class="calendar-watering-rhythm"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Fréquence <?= $nextWatering['repeatDays'] === 'daily' ? 'quotidienne' : 'hebdomadaire' ?> jusqu’au <?= $e($nextWatering['repeatUntil']) ?></p><?php endif; ?>
            <?php if ($nextWatering): ?><p class="calendar-next-watering"><i class="bi bi-calendar-check" aria-hidden="true"></i> Prochain arrosage : <?= $e($nextWatering['date']) ?><?= $nextWatering['time'] !== '' ? ' à ' . $e($nextWatering['time']) : '' ?></p><?php else: ?><p class="calendar-next-watering is-empty">Aucun arrosage prévu pour le moment.</p><?php endif; ?>
            <a href="#calendar-planification" class="calendar-info-action" data-calendar-open-create>Planifier un arrosage <span aria-hidden="true">＋</span></a>
        </article>
        <article class="calendar-full-info-card" id="calendar-month-statistics">
            <p class="eyebrow">Données enregistrées · <?= $e($calendarMonth->format('m/Y')) ?></p>
            <h3>Activités du mois</h3>
            <div class="calendar-statistics-grid">
                <div><strong><?= count($completedEvents) ?></strong><span>Terminées</span></div>
                <div><strong><?= count($plannedEvents) ?></strong><span>Prévues</span></div>
                <div><strong><?= count($wateringEvents) ?></strong><span>Arrosages</span></div>
                <div><strong><?= count($calendarEvents) ?></strong><span>Activités</span></div>
            </div>
        </article>
    </section>
</section>
