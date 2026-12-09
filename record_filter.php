<form method="get" class="filters">
    <label for="filter"><?= h(ucfirst($filterField)) ?></label>
    <select name="<?= h($filterField) ?>" id="filter">
        <option value="">All</option>
        <?php foreach ($filterOptions as $value): ?>
            <option value="<?= h($value) ?>" <?= strcasecmp($filter, $value) === 0 ? 'selected' : '' ?>>
                <?= h(ucwords($value)) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="button button--secondary">Apply filter</button>
</form>
