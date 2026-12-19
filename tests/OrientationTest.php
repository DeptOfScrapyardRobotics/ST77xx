<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;

/** @return array{0: int, 1: int, 2: int, 3: int} width, height, x offset, y offset */
function geometry(object $panel): array
{
    return [$panel->width(), $panel->height(), $panel->config()->get('x_offset'), $panel->config()->get('y_offset')];
}

/*
| A 135×240 ST7789 sits at RAM column 52, row 40 when turned by 180°. The four rotations Adafruit's ST7789 driver uses
| put its window at (52, 40) for MX MY, (40, 53) for MY MV, (53, 40) for none and (40, 52) for MX MV.
*/
it('moves size and offsets with each rotation of a panel smaller than its RAM', function (ST77xxOrientation $orientation, array $expected): void {
    [$panel] = st77xxPanel(ST7789::class, ['width' => 135, 'height' => 240, 'x_offset' => 52, 'y_offset' => 40, 'orientation' => ST77xxOrientation::ROTATED_180]);

    $panel->orientation = $orientation;
    $turned = geometry($panel);
    $panel->orientation = ST77xxOrientation::ROTATED_180;

    expect($turned)->toBe($expected)->and(geometry($panel))->toBe([135, 240, 52, 40]);
})->with([
    'as configured' => [ST77xxOrientation::ROTATED_180, [135, 240, 52, 40]],
    '270°' => [ST77xxOrientation::ROTATED_270, [240, 135, 40, 53]],
    '0°' => [ST77xxOrientation::NORMAL, [135, 240, 53, 40]],
    '90°' => [ST77xxOrientation::ROTATED_90, [240, 135, 40, 52]],
]);

/*
| A 240×240 glass covers rows 0 to 239 of the ST7789's 320. MY counts rows from the far end, so only the turns that
| use it skip the 80 uncovered ones. Seen on a panel: a window at the wrong end shows the picture shifted.
*/
it('finds a 240×240 glass in the ST7789\'s 320 rows in every orientation', function (ST77xxOrientation $orientation, int $x_offset, int $y_offset): void {
    [$panel] = st77xxPanel(ST7789::class);

    $panel->orientation = $orientation;

    expect(geometry($panel))->toBe([240, 240, $x_offset, $y_offset]);
})->with([
    [ST77xxOrientation::NORMAL, 0, 0],
    [ST77xxOrientation::TRANSPOSED, 0, 0],
    [ST77xxOrientation::MIRRORED_LEFT_RIGHT, 0, 0],
    [ST77xxOrientation::ROTATED_90, 0, 0],
    [ST77xxOrientation::MIRRORED_TOP_BOTTOM, 0, 80],
    [ST77xxOrientation::ROTATED_270, 80, 0],
    [ST77xxOrientation::ROTATED_180, 0, 80],
    [ST77xxOrientation::TRANSPOSED_180, 80, 0],
]);

it('exchanges width and height on a panel that fills its RAM, and addresses the turned window', function (string $chip, int $width, int $height, ST77xxOrientation $from, ST77xxOrientation $to): void {
    [$panel, $spi] = st77xxPanel($chip, ['width' => $width, 'height' => $height, 'orientation' => $from]);

    $panel->orientation = $to;
    $spi->forget();
    $panel->fill(0, 0, 0);

    expect(geometry($panel))->toBe([$height, $width, 0, 0])
        ->and(array_slice($spi->commands(), 0, 2))->toBe(st77xxWindow(0, 0, $height - 1, $width - 1));
})->with([
    'ST7735' => [ST7735::class, 132, 162, ST77xxOrientation::NORMAL, ST77xxOrientation::ROTATED_90],
    'ST7789' => [ST7789::class, 240, 320, ST77xxOrientation::NORMAL, ST77xxOrientation::ROTATED_270],
    'ST7796' => [ST7796::class, 480, 320, ST77xxOrientation::TRANSPOSED, ST77xxOrientation::NORMAL],
]);

it('keeps the glass\'s own wiring when the picture turns', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['bgr' => true, 'refresh_bottom_to_top' => true]);

    $panel->orientation = ST77xxOrientation::ROTATED_90;

    expect($spi->commands())->toBe([[0x36, [0x78]]]);
});
