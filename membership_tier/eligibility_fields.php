<fieldset class="workspace-form-section">
    <legend><i class="bi bi-check2-circle" aria-hidden="true"></i> Automatic eligibility</legend>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="required_track">Required background</label>
            <select class="form-select" name="required_track" id="required_track">
                <?php foreach (['Any' => 'Any background'] + array_diff_key(TRACKS, ['Other' => true]) as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= ($form['required_track'] ?? 'Any') === $value ? 'selected' : '' ?>>
                        <?= h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="min_qualification">Minimum qualification</label>
            <select class="form-select" name="min_qualification" id="min_qualification">
                <?php foreach (QUALIFICATIONS as $level => $label): ?>
                    <option value="<?= $level ?>" <?= (string)($form['min_qualification'] ?? '0') === (string)$level ? 'selected' : '' ?>>
                        <?= h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="min_years">Minimum experience (years)</label>
            <input class="form-control" type="number" name="min_years" id="min_years" min="0" max="80"
                   required value="<?= h($form['min_years'] ?? 0) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="tier_rank">Upgrade rank</label>
            <input class="form-control" type="number" name="tier_rank" id="tier_rank" min="0" max="1000"
                   required value="<?= h($form['tier_rank'] ?? 0) ?>">
            <div class="form-text">Members can upgrade to a higher rank.</div>
        </div>
    </div>
</fieldset>

