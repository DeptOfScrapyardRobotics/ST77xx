<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/*
| The bytes are the init sequences the chips' vendors publish. Each breakout's defaults have to add up to them.
*/

it('boots an ST7735 with its init sequence', function (): void {
    [$transport, $spi, , $rst] = st77xxWire();
    $panel = new ST7735($transport, new ST7735Configuration, boot_now: true);

    expect($panel->hasBooted())->toBeTrue()
        ->and($rst->levels)->toBe([true, false, true])
        ->and($spi->commands())->toBe([
            [0x01, []],
            [0x11, []],
            [0xB1, [0x01, 0x2C, 0x2D]],
            [0xB2, [0x01, 0x2C, 0x2D]],
            [0xB3, [0x01, 0x2C, 0x2D, 0x01, 0x2C, 0x2D]],
            [0xB4, [0x07]],
            [0xC0, [0xA2, 0x02, 0x84]],
            [0xC1, [0xC5]],
            [0xC2, [0x0A, 0x00]],
            [0xC3, [0x8A, 0x2A]],
            [0xC4, [0x8A, 0xEE]],
            [0xC5, [0x0E]],
            [0x20, []],
            [0x36, [0xC8]],
            [0x3A, [0x05]],
            [0xE0, [0x02, 0x1C, 0x07, 0x12, 0x37, 0x32, 0x29, 0x2D, 0x29, 0x25, 0x2B, 0x39, 0x00, 0x01, 0x03, 0x10]],
            [0xE1, [0x03, 0x1D, 0x07, 0x06, 0x2E, 0x2C, 0x29, 0x2D, 0x2E, 0x2E, 0x37, 0x3F, 0x00, 0x00, 0x02, 0x10]],
            [0x13, []],
            [0x29, []],
        ]);
});

it('boots an ST7789 with its init sequence', function (): void {
    [$transport, $spi, , $rst] = st77xxWire();
    new ST7789($transport, new ST7789Configuration, boot_now: true);

    expect($rst->levels)->toBe([true, false, true])
        ->and($spi->commands())->toBe([
            [0x28, []],
            [0x11, []],
            [0x36, [0x00]],
            [0x3A, [0x55]],
            [0xB2, [0x0C, 0x0C, 0x00, 0x33, 0x33]],
            [0xB7, [0x35]],
            [0xBB, [0x19]],
            [0xC0, [0x2C]],
            [0xC2, [0x01, 0xFF]],
            [0xC3, [0x12]],
            [0xC4, [0x20]],
            [0xC6, [0x0F]],
            [0xD0, [0xA4, 0xA1]],
            [0xE0, [0xD0, 0x04, 0x0D, 0x11, 0x13, 0x2B, 0x3F, 0x54, 0x4C, 0x18, 0x0D, 0x0B, 0x1F, 0x23]],
            [0xE1, [0xD0, 0x04, 0x0C, 0x11, 0x13, 0x2C, 0x3F, 0x44, 0x51, 0x2F, 0x1F, 0x1F, 0x20, 0x23]],
            [0x21, []],
            [0x13, []],
            [0x29, []],
        ]);
});

it('boots an ST7796 with its init sequence, its own registers unlocked and locked again', function (): void {
    [$transport, $spi, , $rst] = st77xxWire();
    new ST7796($transport, new ST7796Configuration, boot_now: true);

    expect($rst->levels)->toBe([true, false, true])
        ->and($spi->commands())->toBe([
            [0x28, []],
            [0x11, []],
            [0xF0, [0xC3]],
            [0xF0, [0x96]],
            [0x36, [0x28]],
            [0x3A, [0x55]],
            [0xB4, [0x01]],
            [0xB6, [0x80, 0x02, 0x3B]],
            [0xE8, [0x40, 0x8A, 0x00, 0x00, 0x29, 0x19, 0xA5, 0x33]],
            [0xC1, [0x06]],
            [0xC2, [0xA7]],
            [0xC5, [0x18]],
            [0xE0, [0xF0, 0x09, 0x0B, 0x06, 0x04, 0x15, 0x2F, 0x54, 0x42, 0x3C, 0x17, 0x14, 0x18, 0x1B]],
            [0xE1, [0xE0, 0x09, 0x0B, 0x06, 0x04, 0x03, 0x2B, 0x43, 0x42, 0x3B, 0x16, 0x14, 0x17, 0x1B]],
            [0xF0, [0x3C]],
            [0xF0, [0x69]],
            [0x20, []],
            [0x13, []],
            [0x29, []],
        ]);
});

it('boots as configured', function (string $chip, int $color_mode): void {
    [$transport, $spi] = st77xxWire();
    $config = "{$chip}Configuration"::fromArray([
        'orientation' => ST77xxOrientation::ROTATED_90,
        'bgr' => false,
        'color_mode' => ST77xxColorMode::COLOR18,
        'invert_display' => true,
    ]);

    new $chip($transport, $config, boot_now: true);

    expect($spi->commands())->toContain([0x36, [0x60]], [0x3A, [$color_mode]], [0x21, []])
        ->and($spi->commands())->not->toContain([0x20, []]);
})->with([[ST7735::class, 0x06], [ST7789::class, 0x66], [ST7796::class, 0x66]]);

it('names the command the bus refused', function (): void {
    [$transport, $spi] = st77xxWire();
    $spi->answer = -1;

    expect(fn () => new ST7789($transport, new ST7789Configuration, boot_now: true))->toThrow(ST77xxException::class, 'The panel command 0x28 write failed');
});
