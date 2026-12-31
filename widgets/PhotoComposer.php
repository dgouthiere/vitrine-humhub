<?php

namespace humhub\modules\vitrine\widgets;

use humhub\modules\vitrine\components\GalleryPresentation;
use yii\base\Widget;

/**
 * Shared photo composer: horizontal ribbon of tagged photos and a page/series
 * preview using the real public presentation styles, with drag & drop order.
 */
class PhotoComposer extends Widget
{
    public string $idPrefix = 'vt-composer';

    /** @var int[] */
    public array $selectedIds = [];

    /** @var array<int, array<string, mixed>> */
    public array $images = [];

    public string $mode = 'masonry';

    public string $defaultMode = 'masonry';

    public int $columns = 3;

    public string $width = 'wide';

    public int $maxPhotos = 0;

    public bool $showCover = false;

    public int $coverImageId = 0;

    public string $intro = '';

    /** Page section title shown in the preview header. */
    public string $title = '';

    /** Page section subtitle shown in the preview header outside editorial mode. */
    public string $subtitle = '';

    /** @var string page|member_series|article */
    public string $context = 'page';

    public string $textSide = GalleryPresentation::DEFAULT_TEXT_SIDE;

    public int $textWidth = GalleryPresentation::DEFAULT_TEXT_WIDTH;

    /** @var array<string, mixed>|string|null */
    public $presentationOptions = [];

    /**
     * Whether the introduction is also displayed outside the editorial mode
     * (true for member series, false for page containers where the subtitle
     * belongs to the section header).
     */
    public bool $introOutsideEditorial = true;

    public int $vellumDurationMs = 1100;

    public ?string $modeInputSelector = null;

    public ?string $columnsInputSelector = null;

    public ?string $widthInputSelector = null;

    public ?string $introInputSelector = null;

    public ?string $titleInputSelector = null;

    public ?string $textSideInputSelector = null;

    public ?string $textWidthInputSelector = null;

    public ?string $storyFormatInputSelector = null;

    public ?string $showCaptionsInputSelector = null;

    public ?string $viewerDelayInputSelector = null;

    public ?string $frameRatioInputSelector = null;

    public string $frameRatio = GalleryPresentation::DEFAULT_FRAME_RATIO;

    public ?string $frameScaleInputSelector = null;

    public int $frameScale = GalleryPresentation::DEFAULT_FRAME_SCALE;

    public bool $stripDefaultMode = false;

    /** Optional selector: moves the preview section into another container (workbench layout). */
    public ?string $previewTargetSelector = null;

    public function run(): string
    {
        $images = [];
        foreach ($this->images as $image) {
            $id = (int)($image['id'] ?? 0);
            if ($id > 0) {
                $images[$id] = $image;
            }
        }

        $selected = [];
        foreach (array_map('intval', $this->selectedIds) as $id) {
            if (isset($images[$id]) && !empty($images[$id]['available']) && !in_array($id, $selected, true)) {
                $selected[] = $id;
            }
        }
        if ($this->maxPhotos > 0 && count($selected) > $this->maxPhotos) {
            $selected = array_slice($selected, 0, $this->maxPhotos);
        }
        if (!empty($this->coverImageId) && !in_array((int)$this->coverImageId, $selected, true)) {
            $this->coverImageId = 0;
        }

        $context = in_array($this->context, ['page', 'member_series', 'article'], true)
            ? $this->context
            : 'page';
        $defaultMode = $context === 'article' && $this->defaultMode === 'classic'
            ? 'classic'
            : GalleryPresentation::normalize($this->defaultMode, 'masonry');
        $mode = $context === 'article' && $this->mode === 'classic'
            ? 'classic'
            : GalleryPresentation::normalize($this->mode, $defaultMode === 'classic' ? 'masonry' : $defaultMode);

        return $this->render('photo-composer', [
            'idPrefix' => preg_replace('/[^A-Za-z0-9_-]/', '-', $this->idPrefix),
            'images' => $images,
            'selectedIds' => $selected,
            'mode' => $mode,
            'defaultMode' => $defaultMode,
            'columns' => in_array($this->columns, [2, 3, 4], true) ? $this->columns : 3,
            'width' => in_array($this->width, ['normal', 'wide'], true) ? $this->width : 'wide',
            'maxPhotos' => max(0, $this->maxPhotos),
            'showCover' => $this->showCover,
            'coverImageId' => (int)$this->coverImageId,
            'intro' => trim($this->intro),
            'title' => trim($this->title),
            'subtitle' => trim($this->subtitle),
            'introOutsideEditorial' => $this->introOutsideEditorial,
            'context' => $context,
            'textSide' => GalleryPresentation::normalizeTextSide($this->textSide),
            'textWidth' => GalleryPresentation::normalizeTextWidth($this->textWidth),
            'presentationOptions' => GalleryPresentation::normalizePresentationOptions($this->presentationOptions),
            'vellumDurationMs' => max(300, min(3000, $this->vellumDurationMs)),
            'modeInputSelector' => $this->modeInputSelector,
            'columnsInputSelector' => $this->columnsInputSelector,
            'widthInputSelector' => $this->widthInputSelector,
            'introInputSelector' => $this->introInputSelector,
            'titleInputSelector' => $this->titleInputSelector,
            'textSideInputSelector' => $this->textSideInputSelector,
            'textWidthInputSelector' => $this->textWidthInputSelector,
            'storyFormatInputSelector' => $this->storyFormatInputSelector,
            'showCaptionsInputSelector' => $this->showCaptionsInputSelector,
            'viewerDelayInputSelector' => $this->viewerDelayInputSelector,
            'frameRatioInputSelector' => $this->frameRatioInputSelector,
            'frameRatio' => array_key_exists($this->frameRatio, GalleryPresentation::FRAME_RATIOS) ? $this->frameRatio : GalleryPresentation::DEFAULT_FRAME_RATIO,
            'frameScaleInputSelector' => $this->frameScaleInputSelector,
            'frameScale' => GalleryPresentation::normalizeFrameScale($this->frameScale),
            'stripDefaultMode' => $this->stripDefaultMode,
            'previewTargetSelector' => $this->previewTargetSelector,
        ]);
    }
}
