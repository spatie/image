<?php

use Spatie\Image\Drivers\Gd\GdDriver;
use Spatie\Image\Drivers\ImageDriver;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\ColorFormat;

use function Spatie\Snapshots\assertMatchesImageSnapshot;

it('can insert another image', function (
    ImageDriver $driver,
    array $insertArguments,
) {
    $targetFile = $this->tempDir->path("{$driver->driverName()}/watermark.png");

    $testImage = $driver->loadFile(getTestJpg());

    $testImage
        ->insert(getTestFile('watermark.png'), ...$insertArguments)
        ->save($targetFile);

    assertMatchesImageSnapshot($targetFile);
})->with('drivers')->with([
    [[AlignPosition::Center]],
    [[AlignPosition::Top]],
    [[AlignPosition::Left]],
    [[AlignPosition::TopLeft]],
    [[AlignPosition::Bottom]],
    [[AlignPosition::BottomRight]],
    [[AlignPosition::BottomRight, 50, 75]],
    [[AlignPosition::Center, 50, 75]],
    [[AlignPosition::Center, 50, 75, 50]],
    [[AlignPosition::Center, 50, 75, 80]],
    [[AlignPosition::Center, 50, 75, 90]],
]);

it('keeps the transparency of the image it inserts on with gd', function (int $alpha, float $expectedAlpha) {
    $overlay = (new GdDriver)->new(20, 20, 'rgba(0, 0, 0, 0)');
    imagefilledrectangle($overlay->image(), 10, 0, 19, 19, 0xFF0000);

    $image = (new GdDriver)
        ->new(40, 40, 'rgba(0, 0, 0, 0)')
        ->insert($overlay, AlignPosition::TopLeft, alpha: $alpha);

    expect($image->pickColor(5, 5, ColorFormat::Array)[3])->toBe(0.0)
        ->and($image->pickColor(15, 5, ColorFormat::Array))->toBe([255, 0, 0, $expectedAlpha])
        ->and($image->pickColor(30, 30, ColorFormat::Array)[3])->toBe(0.0);
})->with([
    [100, 1.0],
    [50, 0.5],
]);

it('can insert a transparent image on a palette image with gd', function () {
    $image = (new GdDriver)->loadFile(getTestGif());
    $colorBefore = $image->pickColor(300, 10, ColorFormat::Array);

    $image->insert((new GdDriver)->new(40, 40, 'rgba(0, 0, 0, 0)'), AlignPosition::TopRight);

    expect($image->pickColor(300, 10, ColorFormat::Array))->toBe($colorBefore);
});
