<?php

namespace humhub\modules\vitrine\components;

/**
 * Single catalogue of photo presentation modes shared by page containers and
 * member series. Historical aliases remain accepted.
 */
class GalleryPresentation
{
    public const DEFAULT_MODE = 'masonry';
    public const TEXT_IMAGE_MODE = 'text_image';
    public const TEXT_IMAGE_FRAME_MODE = 'text_image_frame';
    public const DEFAULT_FRAME_RATIO = 'landscape';
    public const DEFAULT_FRAME_SCALE = 100;
    public const MIN_FRAME_SCALE = 30;
    public const MAX_FRAME_SCALE = 100;
    public const FRAME_SCALE_STEP = 5;
    public const FRAME_RATIOS = [
        'auto' => 'Auto (format de l’image)',
        'landscape' => 'Paysage 4:3',
        'square' => 'Carré 1:1',
        'portrait' => 'Portrait 3:4',
    ];
    public const DEFAULT_TEXT_SIDE = 'left';
    public const DEFAULT_TEXT_WIDTH = 40;
    public const MIN_TEXT_WIDTH = 20;
    public const MAX_TEXT_WIDTH = 80;
    public const STORY_FORMATS = [
        'wide' => 'Pleine largeur',
        'fullheight' => 'Pleine hauteur d’écran',
    ];
    public const VIEWER_DELAYS = [
        0 => 'Désactivé',
        3 => '3 secondes',
        5 => '5 secondes',
        8 => '8 secondes',
    ];

    private const DEFINITIONS = [
        'row' => [
            'label' => 'Ligne classique',
            'description' => 'Les photos défilent sur une ligne, à hauteur commune.',
        ],
        'carousel' => [
            'label' => 'Carrousel',
            'description' => 'Une navigation par flèches et défilement horizontal.',
        ],
        'masonry' => [
            'label' => 'Mosaïque (colonnes)',
            'description' => 'Les photos sont disposées en colonnes, façon mosaïque.',
            'aliases' => ['mosaic'],
        ],
        'grid' => [
            'label' => 'Grille régulière',
            'description' => 'Une grille régulière de vignettes au format harmonisé.',
        ],
        'vellum' => [
            'label' => 'Papier calque — lignes',
            'description' => 'Calques révélés photo par photo ; les photos passent à la ligne et s’adaptent à leur nombre et à leur format.',
        ],
        'vellum_grid' => [
            'label' => 'Papier calque — grille',
            'description' => 'Calques révélés photo par photo sur une grille de 2 ou 3 colonnes, toutes les photos visibles.',
        ],
        'film' => [
            'label' => 'Pellicule',
            'description' => 'Une bande de pellicule argentique horizontale.',
        ],
        'polaroid' => [
            'label' => 'Polaroid',
            'description' => 'Des tirages papier blancs légèrement inclinés.',
        ],
        'fan' => [
            'label' => 'Éventail',
            'description' => 'Les tirages s’ouvrent en éventail au survol.',
        ],
        'text_image' => [
            'label' => 'Texte + images',
            'description' => 'Le texte dans une colonne à gauche ou à droite des photos, avec largeur réglable.',
        ],
        'text_image_frame' => [
            'label' => 'Texte + images cadrées',
            'description' => 'Le texte dans une colonne à gauche ou à droite, images présentées dans un cadre délimité qui préserve leur ratio.',
        ],
        'editorial' => [
            'label' => 'Éditorial / Bento',
            'description' => 'Composition asymétrique : ouverture, diptyque, trios décalés et note d’intention.',
        ],
        'story' => [
            'label' => 'Récit vertical / Plein écran',
            'description' => 'Les photos s’enchaînent verticalement en très grand format avec de larges respirations et des légendes.',
        ],
        'viewer' => [
            'label' => 'Visionneuse directe',
            'description' => 'Une photo à la fois en grand format, navigation sur place sans modale, avec défilement automatique optionnel.',
        ],
        'stack' => [
            'label' => 'Pile organique « tirages papier »',
            'description' => 'Des tirages empilés et légèrement inclinés ; un clic ou un glissement fait passer la photo du dessus sous le paquet.',
        ],
        'book' => [
            'label' => 'Livre « Éditoriale / Épurée »',
            'description' => 'Une double page minimaliste à plat avec reliure centrale, pensée pour les diptyques et la lecture par paires.',
        ],
    ];

    /**
     * @return array<string, array{label:string, description:string}>
     */
    public static function defaultOptions(): array
    {
        $result = [];
        foreach (self::DEFINITIONS as $key => $definition) {
            $result[$key] = [
                'label' => $definition['label'],
                'description' => $definition['description'],
            ];
        }

        return $result;
    }

    /**
     * @return array<string, array{label:string, description:string}>
     */
    public static function options(): array
    {
        $defaults = self::defaultOptions();
        $result = [];

        foreach (self::configuredOrder($defaults) as $key) {
            if (isset($defaults[$key])) {
                $result[$key] = $defaults[$key];
            }
        }

        $descriptions = self::configuredDescriptions();
        foreach ($result as $key => $option) {
            if (isset($descriptions[$key]) && trim((string)$descriptions[$key]) !== '') {
                $result[$key]['description'] = trim((string)$descriptions[$key]);
            }
        }

        return $result;
    }

    /**
     * @param array<string, array{label:string, description:string}> $defaults
     * @return string[]
     */
    private static function configuredOrder(array $defaults): array
    {
        $order = [];
        $raw = self::moduleSetting('presentationOrder', []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) {
            foreach ($raw as $key) {
                $key = trim((string)$key);
                if (isset($defaults[$key]) && !in_array($key, $order, true)) {
                    $order[] = $key;
                }
            }
        }
        foreach (array_keys($defaults) as $key) {
            if (!in_array($key, $order, true)) {
                $order[] = $key;
            }
        }

        return $order;
    }

    /**
     * @return array<string, string>
     */
    private static function configuredDescriptions(): array
    {
        $raw = self::moduleSetting('presentationDescriptions', []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $descriptions = [];
        foreach ($raw as $key => $description) {
            if (is_string($key) && isset(self::DEFINITIONS[$key]) && is_string($description)) {
                $descriptions[$key] = $description;
            }
        }

        return $descriptions;
    }

    private static function moduleSetting(string $key, $default)
    {
        try {
            if (class_exists('\Yii') && \Yii::$app !== null && \Yii::$app->hasModule('vitrine')) {
                $module = \Yii::$app->getModule('vitrine');
                if ($module !== null && isset($module->settings)) {
                    return $module->settings->get($key, $default);
                }
            }
        } catch (\Throwable $exception) {
        }

        return $default;
    }

    /**
     * @return array{story_format:string, show_captions:int, viewer_delay:int}
     */
    public static function defaultPresentationOptions(): array
    {
        return [
            'story_format' => 'wide',
            'show_captions' => 1,
            'viewer_delay' => 0,
            'frame_ratio' => self::DEFAULT_FRAME_RATIO,
            'frame_scale' => self::DEFAULT_FRAME_SCALE,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function frameScaleChoices(): array
    {
        $choices = [];
        for ($value = self::MAX_FRAME_SCALE; $value >= self::MIN_FRAME_SCALE; $value -= 15) {
            $choices[] = $value;
        }
        if (!in_array(self::MIN_FRAME_SCALE, $choices, true)) {
            $choices[] = self::MIN_FRAME_SCALE;
        }

        return $choices;
    }

    public static function normalizeFrameScale($value): int
    {
        if (!is_numeric($value)) {
            return self::DEFAULT_FRAME_SCALE;
        }
        $scale = (int)round(((float)$value) / self::FRAME_SCALE_STEP) * self::FRAME_SCALE_STEP;

        return max(self::MIN_FRAME_SCALE, min(self::MAX_FRAME_SCALE, $scale));
    }

    /**
     * Accepts an array or a JSON string and normalizes presentation options.
     *
     * @param mixed $raw
     * @return array{story_format:string, show_captions:int, viewer_delay:int}
     */
    public static function normalizePresentationOptions($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            $raw = [];
        }

        $defaults = self::defaultPresentationOptions();
        $storyFormat = (string)($raw['story_format'] ?? $defaults['story_format']);
        if (!array_key_exists($storyFormat, self::STORY_FORMATS)) {
            $storyFormat = $defaults['story_format'];
        }

        $showCaptions = array_key_exists('show_captions', $raw)
            ? (in_array((string)$raw['show_captions'], ['0', 'false', 'off'], true) ? 0 : (empty($raw['show_captions']) ? 0 : 1))
            : $defaults['show_captions'];

        $viewerDelay = (int)($raw['viewer_delay'] ?? $defaults['viewer_delay']);
        if (!array_key_exists($viewerDelay, self::VIEWER_DELAYS)) {
            $viewerDelay = $defaults['viewer_delay'];
        }

        $frameRatio = (string)($raw['frame_ratio'] ?? $defaults['frame_ratio']);
        if (!array_key_exists($frameRatio, self::FRAME_RATIOS)) {
            $frameRatio = $defaults['frame_ratio'];
        }
        $frameScale = array_key_exists('frame_scale', $raw)
            ? self::normalizeFrameScale($raw['frame_scale'])
            : $defaults['frame_scale'];

        return [
            'story_format' => $storyFormat,
            'show_captions' => $showCaptions,
            'viewer_delay' => $viewerDelay,
            'frame_ratio' => $frameRatio,
            'frame_scale' => $frameScale,
        ];
    }

    /**
     * @param mixed $raw
     */
    public static function encodePresentationOptions($raw): string
    {
        return json_encode(self::normalizePresentationOptions($raw), JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param mixed $raw
     * @return array{story_format:string, show_captions:int, viewer_delay:int}
     */
    public static function decodePresentationOptions($raw): array
    {
        return self::normalizePresentationOptions($raw);
    }

    public static function stackRotation(int $seed): float
    {
        $seed = abs($seed);
        return (($seed * 37) % 81 - 40) / 10;
    }

    /**
     * @return string[]
     */
    public static function keys(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    /**
     * Keys accepted from legacy data (including aliases).
     *
     * @return string[]
     */
    public static function allowedKeys(): array
    {
        $keys = self::keys();
        foreach (self::DEFINITIONS as $definition) {
            foreach ((array)($definition['aliases'] ?? []) as $alias) {
                $keys[] = $alias;
            }
        }

        return array_values(array_unique($keys));
    }

    public static function normalize($mode, string $fallback = self::DEFAULT_MODE): string
    {
        $mode = trim((string)$mode);
        if ($mode === 'mosaic') {
            $mode = 'masonry';
        }
        if (isset(self::DEFINITIONS[$mode])) {
            return $mode;
        }

        return isset(self::DEFINITIONS[$fallback]) ? $fallback : self::DEFAULT_MODE;
    }

    public static function label(string $mode): string
    {
        $mode = self::normalize($mode);
        return self::DEFINITIONS[$mode]['label'] ?? $mode;
    }

    /**
     * @return array<string, string>
     */
    public static function textSideOptions(): array
    {
        return [
            'left' => 'À gauche',
            'right' => 'À droite',
        ];
    }

    public static function normalizeTextSide($value): string
    {
        $value = trim((string)$value);

        return array_key_exists($value, self::textSideOptions()) ? $value : self::DEFAULT_TEXT_SIDE;
    }

    public static function normalizeTextWidth($value): int
    {
        $width = (int)$value;
        if ($width <= 0) {
            return self::DEFAULT_TEXT_WIDTH;
        }

        return max(self::MIN_TEXT_WIDTH, min(self::MAX_TEXT_WIDTH, $width));
    }

    public static function usesColumns(string $mode): bool
    {
        return self::normalize($mode) === 'masonry';
    }

    public static function isHorizontal(string $mode): bool
    {
        return in_array(self::normalize($mode), ['row', 'carousel', 'film', 'polaroid', 'fan'], true);
    }
}
