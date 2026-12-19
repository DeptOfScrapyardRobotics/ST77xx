<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\Tests\Support\FakeSPITransport;

/*
| Addresses here are plain numbers: the fake bus records them and reads nothing. Each panel is 16×8 with no offsets.
*/

/** The wire for a window, then sends from memory. */
function windowThenMemory(int $x0, int $y0, int $x1, int $y1, array $spans): array
{
    return [
        ['cmd', [0x2A]], ['data', [0, $x0, 0, $x1]],
        ['cmd', [0x2B]], ['data', [0, $y0, 0, $y1]],
        ['cmd', [0x2C]],
        ...array_map(fn (array $span): array => ['memory', [$span]], $spans),
    ];
}

it('sends a whole frame from memory in packets', function (string $chip): void {
    [$panel, $spi] = st77xxPanel($chip, ['width' => 16, 'height' => 8, 'max_packet_size' => 64]);

    $panel->transmitFrom(0, 0, [[0x1000, 256]]);

    expect($spi->wire)->toBe(windowThenMemory(0, 0, 15, 7, [[0x1000, 64], [0x1040, 64], [0x1080, 64], [0x10C0, 64]]));
})->with([ST7735::class, ST7789::class, ST7796::class]);

it('sends a region\'s rows from where they lie in a larger frame', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['width' => 16, 'height' => 8, 'max_packet_size' => 12]);

    $panel->transmitFrom(2, 3, [[0x1000, 8], [0x1020, 8]], 4, 2);

    expect($spi->wire)->toBe(windowThenMemory(2, 3, 5, 4, [[0x1000, 8], [0x1020, 4], [0x1024, 4]]));
});

it('takes the bytes a window holds in each color mode', function (int $bits, int $width, int $bytes): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['width' => 16, 'height' => 8]);
    $panel->setPixelFormat($bits);
    $spi->forget();

    $panel->transmitFrom(0, 0, [[0x1000, $bytes]], $width, 2);

    expect($spi->wire)->toBe(windowThenMemory(0, 0, $width - 1, 1, [[0x1000, $bytes]]));
})->with([[12, 4, 12], [16, 5, 20], [18, 5, 30]]);

it('refuses a window or byte count that does not fit, before anything is sent', function (Closure $send, string $message): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['width' => 16, 'height' => 8]);

    expect(fn () => $send($panel))->toThrow(ST77xxException::class, $message)->and($spi->wire)->toBe([]);
})->with([
    'too few' => [fn (ST7789 $panel) => $panel->transmitFrom(0, 0, [[0x1000, 200], [0x2000, 55]]), 'needs 256 bytes for its window in this color mode, and was given 255'],
    'too many' => [fn (ST7789 $panel) => $panel->transmit(2, 3, array_fill(0, 17, 0), 4, 2), 'needs 16 bytes'],
    'off the glass' => [fn (ST7789 $panel) => $panel->transmitFrom(10, 0, [[0x1000, 32]], 8, 2), 'window 8×2 at (10, 0) does not fit'],
]);

it('refuses a 12-bit window that ends inside a byte', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['width' => 16, 'height' => 8]);
    $panel->setPixelFormat(12);
    $spi->forget();

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 15]], 5, 2))->toThrow(ST77xxException::class, 'width 5 must be a multiple of 2 pixels in 12-bit color')
        ->and($spi->wire)->toBe([]);
});

it('says so when its bus cannot send from memory', function (): void {
    [$transport, $spi] = st77xxWire();
    $panel = new ST7789($transport, new \DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789Configuration);

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 240 * 240 * 2]]))->toThrow(ST77xxException::class, 'cannot send this on its bus ['.FakeSPITransport::class.']')
        ->and($panel->pixelBus())->toBeNull()
        ->and($spi->writes)->toBe([]);
});

it('throws when the bus refuses the pixels', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class, ['width' => 16, 'height' => 8]);
    $spi->refuse_memory = true;

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 256]]))->toThrow(ST77xxException::class, 'The panel data write failed');
});
