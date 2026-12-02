<?php

use Amichiamoci\Models\Event;

assert(isset($parishes) && is_array($parishes));
assert(isset($csrf) && is_string($csrf));

?>
<input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($csrf) ?>"
>
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="form-floating">
            <select
                class="form-select"
                id="parish"
                name="parish"
                required
            >
                <option value="">Scegli una parrocchia</option>
                <?php foreach ($parishes as $parish) { ?>
                    <option
                        value="<?= $parish->Id ?>"
                        <?= ($event['parish'] ?? null) == $parish->Id ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($parish->Name) ?>
                    </option>
                <?php } ?>
            </select>
            <label for="parish">Luogo</label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-floating">
            <input
                class="form-control"
                type="datetime-local"
                name="start"
                id="start"
                value="<?= htmlspecialchars(str_replace(' ', 'T', substr($event['starts_at'] ?? '', 0, 16))) ?>"
                required
            >
            <label for="start">Inizio (ora italiana)</label>
        </div>
    </div>
</div>
<div class="form-floating mb-3">
    <select
        class="form-select"
        id="registration-label"
        name="registration_label"
    >
        <option value="">Nessuna iscrizione</option>
        <?php foreach (Event::REGISTRATION_LABELS as $label) { ?>
            <option
                value="<?= htmlspecialchars($label) ?>"
                <?= ($event['registration_label'] ?? null) === $label ? 'selected' : '' ?>
            ><?= htmlspecialchars($label) ?></option>
        <?php } ?>
    </select>
    <label for="registration-label">Modalità di iscrizione</label>
</div>
<div class="form-check form-switch mb-3">
    <input
        class="form-check-input"
        type="checkbox"
        role="switch"
        name="show_food_needs"
        id="show-food-needs"
        value="1"
        <?= ($event['show_food_needs'] ?? true) ? 'checked' : '' ?>
    >
    <label for="show-food-needs">Mostra esigenze alimentari</label>
</div>
