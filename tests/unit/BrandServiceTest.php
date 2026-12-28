<?php

declare(strict_types=1);

namespace humhub\modules\vitrine\tests\unit;

use humhub\modules\vitrine\components\BrandService;
use PHPUnit\Framework\TestCase;
use yii\web\UploadedFile;

class BrandServiceTest extends TestCase
{
    public function testFontOptionsExposeExpectedChoicesAndDefaultPalatino(): void
    {
        $options = BrandService::fontOptions();

        $this->assertSame([
            'palatino',
            'georgia',
            'cormorant-light',
            'cormorant-regular',
            'playfair',
            'libre-baskerville',
            'montserrat-light',
            'jakarta-light',
            'jakarta-regular',
        ], array_keys($options));

        $this->assertStringStartsWith('"Palatino Linotype"', BrandService::fontStack(BrandService::FONT_DEFAULT));
        $this->assertTrue(BrandService::isValidFont('jakarta-light'));
        $this->assertTrue(BrandService::isValidFont('jakarta-regular'));
        $this->assertFalse(BrandService::isValidFont('comic-sans'));
        $this->assertSame(BrandService::fontStack('palatino'), BrandService::fontStack('unknown'));
    }

    public function testLogoPositionsAndStackFallbacks(): void
    {
        $this->assertSame(['none', 'before', 'after'], array_keys(BrandService::logoPositions()));
        $this->assertTrue(BrandService::isValidPosition('none'));
        $this->assertTrue(BrandService::isValidPosition('before'));
        $this->assertTrue(BrandService::isValidPosition('after'));
        $this->assertFalse(BrandService::isValidPosition('left'));

        $this->assertStringContainsString('VtPlusJakartaSansLight', BrandService::fontStack('jakarta-light'));
        $this->assertStringContainsString('VtCormorantGaramondRegular', BrandService::fontStack('cormorant-regular'));
    }

    public function testValidateLogoUploadAcceptsPngAndRejectsOtherFormats(): void
    {
        // 1x1 transparent PNG.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $pngPath = tempnam(sys_get_temp_dir(), 'vt-logo-');
        file_put_contents($pngPath, $png);

        try {
            $upload = new UploadedFile([
                'name' => 'logo.png',
                'tempName' => $pngPath,
                'type' => 'image/png',
                'size' => filesize($pngPath),
                'error' => UPLOAD_ERR_OK,
            ]);
            $this->assertNull(BrandService::validateLogoUpload($upload));
        } finally {
            @unlink($pngPath);
        }

        $svgPath = tempnam(sys_get_temp_dir(), 'vt-logo-');
        file_put_contents($svgPath, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        try {
            $upload = new UploadedFile([
                'name' => 'logo.svg',
                'tempName' => $svgPath,
                'type' => 'image/svg+xml',
                'size' => filesize($svgPath),
                'error' => UPLOAD_ERR_OK,
            ]);
            $this->assertNotNull(BrandService::validateLogoUpload($upload));
        } finally {
            @unlink($svgPath);
        }
    }
}
