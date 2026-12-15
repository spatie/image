<?php

use Spatie\Image\Drivers\ImageDriver;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\Unit;
use Spatie\Image\Image;
use Spatie\Pixelmatch\Pixelmatch;

use function Spatie\Snapshots\assertMatchesImageSnapshot;

it('truncates fractional percentage watermark padding and size without deprecations', function (ImageDriver $driver) {
    $image = $driver->loadFile(getTestJpg())->resize(103, 79);
    $expectedImage = Image::useImageDriver($driver->driverName())
        ->loadFile(getTestJpg())
        ->resize(103, 79)
        ->watermark(
            getTestFile('watermark.png'),
            position: AlignPosition::TopLeft,
            paddingX: 25,
            paddingY: 7,
            width: 33,
            height: 21,
            fit: Fit::Stretch,
        );

    set_error_handler(function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }, E_DEPRECATED);

    try {
        $image->watermark(
            getTestFile('watermark.png'),
            position: AlignPosition::TopLeft,
            paddingX: 25,
            paddingY: 10,
            paddingUnit: Unit::Percent,
            width: 33,
            widthUnit: Unit::Percent,
            height: 27,
            heightUnit: Unit::Percent,
            fit: Fit::Stretch,
        );
    } finally {
        restore_error_handler();
    }

    $actualPath = $this->tempDir->path("{$driver->driverName()}/percentage-watermark.png");
    $expectedPath = $this->tempDir->path("{$driver->driverName()}/pixel-watermark.png");

    $image->save($actualPath);
    $expectedImage->save($expectedPath);

    expect(Pixelmatch::new($actualPath, $expectedPath)->threshold(0)->includeAa()->mismatchedPixels())->toBe(0);
})->with('drivers');

it('can insert watermark to image', function (
    ImageDriver $driver,
    array $watermarkArguments,
) {
    $targetFile = $this->tempDir->path("{$driver->driverName()}/watermark.png");

    $testImage = $driver->loadFile(getTestJpg());

    $testImage
        ->watermark(getTestFile('watermark.png'), AlignPosition::BottomRight, ...$watermarkArguments)
        ->save($targetFile);

    assertMatchesImageSnapshot($targetFile);
})->with('drivers')->with([
    'padding 25,10px' => [[25, 10]],
    'padding 10,25px' => [[10, 25]],
    'padding 25,10%' => [[25, 10, Unit::Percent]],
    'padding 10,25%' => [[10, 25, Unit::Percent]],
    'width 100px' => [[0, 0, Unit::Pixel, 100]],
    'width 50%' => [[0, 0, Unit::Pixel, 50, Unit::Percent]],
    'width 0,height 50px' => [[0, 0, Unit::Pixel, 0, Unit::Pixel, 50]],
    'width 100px, height 50px' => [[0, 0, Unit::Pixel, 100, Unit::Pixel, 50]],
    'width 100px, height 50%' => [[0, 0, Unit::Pixel, 100, Unit::Pixel, 50, Unit::Percent]],
    'width 100px, height 50px, strech' => [[0, 0, Unit::Pixel, 100, Unit::Pixel, 50, Unit::Pixel, Fit::Stretch]],
    'width 100%, height 50%, strech' => [[0, 0, Unit::Pixel, 100, Unit::Percent, 50, Unit::Percent, Fit::Stretch]],
    'opacity 50%' => [[0, 0, Unit::Pixel, 100, Unit::Percent, 50, Unit::Percent, Fit::Contain, 50]],
    'opacity 25%' => [[0, 0, Unit::Pixel, 100, Unit::Percent, 50, Unit::Percent, Fit::Contain, 25]],
]);
