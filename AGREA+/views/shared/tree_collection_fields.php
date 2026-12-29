<?php if ($error !== ""): ?>
    <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
<?php endif; ?>

<form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, "UTF-8") ?>" class="tree-collection-form" enctype="multipart/form-data" novalidate>
<?= csrf_field() ?>
    <label for="tree_type_count">How many tree types does this farm have? *</label>
    <input id="tree_type_count" name="tree_type_count" type="text" inputmode="decimal" value="<?= (int)$treeTypeCount ?>" data-rules="required|number|int|min:1|max:50">
    <p class="form-hint">Add one entry for each different type of tree. You can record up to 50 types.</p>

    <div id="tree-type-rows">
        <?php foreach ($trees as $index => $tree): ?>
            <fieldset class="tree-type-card">
                <legend>Tree Type <?= $index + 1 ?></legend>
                <div><label for="tree_type_<?= $index ?>">Tree Type *</label>
                <input id="tree_type_<?= $index ?>" name="trees[<?= $index ?>][tree_type]" placeholder="e.g. Olive, Orange, Lemon" value="<?= htmlspecialchars($tree["tree_type"] ?? "", ENT_QUOTES, "UTF-8") ?>" data-rules="required|maxlen:100"></div>
                <div><label for="quantity_<?= $index ?>">Quantity *</label>
                <input id="quantity_<?= $index ?>" type="text" inputmode="decimal" name="trees[<?= $index ?>][quantity]" value="<?= htmlspecialchars((string)($tree["quantity"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|int|min:1"></div>
                <div><label for="area_size_<?= $index ?>">Area Size (hectares) *</label>
                <input id="area_size_<?= $index ?>" type="text" inputmode="decimal" name="trees[<?= $index ?>][area_size]" value="<?= htmlspecialchars((string)($tree["area_size"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|min:0.01"></div>
                <div><label for="planting_year_<?= $index ?>">Planting Year *</label>
                <input id="planting_year_<?= $index ?>" type="text" inputmode="decimal" name="trees[<?= $index ?>][planting_year]" value="<?= htmlspecialchars((string)($tree["planting_year"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-rules="required|number|int|min:1901|max:<?= (int)date("Y") ?>"></div>
                <input type="hidden" name="trees[<?= $index ?>][image_path]" value="<?= htmlspecialchars((string)($tree["image_path"] ?? ""), ENT_QUOTES, "UTF-8") ?>">
                <?php if (!empty($tree["image_path"])): ?>
                    <div><label>Current photo</label><img src="<?= htmlspecialchars($tree["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Tree photo" style="width:140px;height:140px;object-fit:cover;border-radius:12px;"></div>
                <?php endif; ?>
                <div><label for="photo_<?= $index ?>">Tree photo (optional)</label>
                <input id="photo_<?= $index ?>" name="trees[<?= $index ?>][photo]" type="file" accept="image/jpeg,image/png,image/webp"></div>
            </fieldset>
        <?php endforeach; ?>
    </div>

    <button type="submit">Save Tree Types</button>
</form>

<script>
(() => {
    const countInput = document.getElementById('tree_type_count');
    const rows = document.getElementById('tree-type-rows');
    const maxYear = <?= (int)date("Y") ?>;

    function addField(label, name, rules, placeholder = '') {
        const wrapper = document.createElement('div');
        const inputId = name.replace(/[^a-z0-9_]/gi, '_');
        const labelElement = document.createElement('label');
        labelElement.htmlFor = inputId;
        labelElement.textContent = label + ' *';
        const input = document.createElement('input');
        input.id = inputId;
        input.name = name;
        input.type = 'text';
        input.setAttribute('data-rules', rules);
        if (placeholder) input.placeholder = placeholder;
        wrapper.append(labelElement, input);
        return wrapper;
    }

    function addPhoto(index) {
        const wrapper = document.createElement('div');
        const labelElement = document.createElement('label');
        const inputId = `photo_${index}`;
        labelElement.htmlFor = inputId;
        labelElement.textContent = 'Tree photo (optional)';
        const input = document.createElement('input');
        input.id = inputId;
        input.name = `trees[${index}][photo]`;
        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp';
        wrapper.append(labelElement, input);
        return wrapper;
    }

    function makeCard(index) {
        const card = document.createElement('fieldset');
        card.className = 'tree-type-card';
        const legend = document.createElement('legend');
        legend.textContent = 'Tree Type ' + (index + 1);
        card.append(legend);
        card.append(addField('Tree Type', `trees[${index}][tree_type]`, 'required|maxlen:100', 'e.g. Olive, Orange, Lemon'));
        card.append(addField('Quantity', `trees[${index}][quantity]`, 'required|number|int|min:1'));
        card.append(addField('Area Size (hectares)', `trees[${index}][area_size]`, 'required|number|min:0.01'));
        card.append(addField('Planting Year', `trees[${index}][planting_year]`, `required|number|int|min:1901|max:${maxYear}`));
        card.append(addPhoto(index));
        return card;
    }

    function resizeCards() {
        const target = Math.max(1, Math.min(50, parseInt(countInput.value, 10) || 1));
        countInput.value = target;
        while (rows.children.length > target) rows.lastElementChild.remove();
        while (rows.children.length < target) rows.append(makeCard(rows.children.length));
        Array.from(rows.children).forEach((card, index) => {
            card.querySelector('legend').textContent = 'Tree Type ' + (index + 1);
        });
    }

    countInput.addEventListener('change', resizeCards);
    resizeCards();
})();
</script>
