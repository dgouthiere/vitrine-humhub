<?php

use humhub\helpers\Html;
use yii\helpers\Url;

/* @var $names array<int, array{slug: string, name: string}> */

$items = [];
foreach ((array)($names ?? []) as $item) {
    $slug = trim((string)($item['slug'] ?? ''));
    if ($slug === '') {
        continue;
    }

    $items[] = [
        'slug' => $slug,
        'name' => trim((string)($item['name'] ?? $slug)),
        'url' => Url::to(['/vitrine/members/view', 'slug' => $slug]),
    ];
}

if (empty($items)) {
    return;
}

$searchIndex = isset($GLOBALS['vtMemberSearchIndex']) ? (int)$GLOBALS['vtMemberSearchIndex'] + 1 : 1;
$GLOBALS['vtMemberSearchIndex'] = $searchIndex;
$inputId = 'vt-member-search-input-' . $searchIndex;
$listId = 'vt-member-search-list-' . $searchIndex;
$json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="vt-member-search" data-vt-member-search>
    <input
        type="text"
        class="vt-member-search__input"
        id="<?= Html::encode($inputId) ?>"
        data-vt-member-search-input
        placeholder="Rechercher un membre…"
        aria-label="Rechercher un membre"
        autocomplete="off"
        role="combobox"
        aria-autocomplete="list"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="<?= Html::encode($listId) ?>"
    >
    <div
        class="vt-member-search__suggestions"
        id="<?= Html::encode($listId) ?>"
        role="listbox"
        aria-label="Membres"
        data-vt-member-search-list
        hidden
    ></div>
    <script type="application/json" data-vt-member-search-data><?= $json !== false ? $json : '[]' ?></script>
</div>
