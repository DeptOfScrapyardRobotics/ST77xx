<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\Tests\Support\FakeMemorySPITransport;
use DeptOfScrapyardRobotics\Displays\ST77xx\Tests\Support\FakeOutputPin;
use DeptOfScrapyardRobotics\Displays\ST77xx\Tests\Support\FakeSPITransport;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\ST77xxSPITransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;

/*
| Addresses here are plain numbers: the fake buses record them and read nothing, so no memory is behind them.
| Each panel is a 16×8 one with no offsets, booted, with its boot traffic forgotten. Byte counts per window:
|   12-bit RGB444: 3 bytes per 2 pixels   16-bit RGB565: 2 bytes   18-bit RGB666: 3 bytes
*/

dataset('memory panels', [
    'ST7735' => [fn (ST77xxSPITransport $t, int $packet) => new ST7735($t, new ST7735Configuration(width: 16, height: 8, x_offset: 0, y_offset: 0, max_packet_size: $packet), boot_now: true)],
    'ST7789' => [fn (ST77xxSPITransport $t, int $packet) => new ST7789($t, new ST7789Configuration(width: 16, height: 8, x_offset: 0, y_offset: 0, max_packet_size: $packet), boot_now: true)],
    'ST7796' => [fn (ST77xxSPITransport $t, int $packet) => new ST7796($t, new ST7796Configuration(width: 16, height: 8, x_offset: 0, y_offset: 0, max_packet_size: $packet), boot_now: true)],
]);

/** @return array{0: TransmitsFromMemory, 1: FakeMemorySPITransport} */
function memoryPanel(Closure $make, int $packet = 2048): array
{
    $dc = new FakeOutputPin(1);
    $spi = new FakeMemorySPITransport($dc);
    $panel = $make(new ST77xxSPITransport($spi, $dc, new FakeOutputPin(2)), $packet);
    $spi->forget();

    return [$panel, $spi];
}

/** The wire for a window, RAMWR, then sends from memory: [kind, bytes] writes and ['memory', spans]. */
function windowThenMemory(int $x0, int $y0, int $x1, int $y1, array $packets): array
{
    return [
        ['cmd', [0x2A]], ['data', [$x0 >> 8, $x0 & 0xFF, $x1 >> 8, $x1 & 0xFF]],
        ['cmd', [0x2B]], ['data', [$y0 >> 8, $y0 & 0xFF, $y1 >> 8, $y1 & 0xFF]],
        ['cmd', [0x2C]],
        ...array_map(fn (array $packet): array => ['memory', $packet], $packets),
    ];
}

it('transmits from memory', function (Closure $make): void {
    [$panel] = memoryPanel($make);

    expect($panel)->toBeInstanceOf(TransmitsFromMemory::class);
})->with('memory panels');

it('sends a whole frame from memory: window, memory write, then the spans in packets with DC high', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make, packet: 64);

    $panel->transmitFrom(0, 0, [[0x1000, 256]]);

    expect($spi->wire)->toBe(windowThenMemory(0, 0, 15, 7, [
        [[0x1000, 64]], [[0x1040, 64]], [[0x1080, 64]], [[0x10C0, 64]],
    ]));
})->with('memory panels');

it('sends a region from memory, cutting spans only at packet boundaries', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make, packet: 12);

    $panel->transmitFrom(2, 3, [[0x1000, 10], [0x2000, 6]], 4, 2);

    expect($spi->wire)->toBe(windowThenMemory(2, 3, 5, 4, [
        [[0x1000, 10], [0x2000, 2]],
        [[0x2002, 4]],
    ]));
})->with('memory panels');

it('takes the bytes a window holds in each color mode the chip states', function (Closure $make, int $bits, int $bytes): void {
    [$panel, $spi] = memoryPanel($make);
    $panel->setPixelFormat($bits);
    $spi->forget();

    $panel->transmitFrom(0, 0, [[0x1000, $bytes]], 4, 2);

    expect($spi->wire)->toBe(windowThenMemory(0, 0, 3, 1, [[[0x1000, $bytes]]]));
})->with('memory panels')->with([
    '12-bit, 4×2' => [12, 12],
    '16-bit, 4×2' => [16, 16],
    '18-bit, 4×2' => [18, 24],
]);

it('refuses a 12-bit window of an odd width before any command', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make);
    $panel->setPixelFormat(12);
    $spi->forget();

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 15]], 5, 2))
        ->toThrow(ST77xxException::class, 'ST77xx transmitFrom() window width 5 is not a whole number of 2-pixel column units in')
        ->and($spi->wire)->toBe([]);
})->with('memory panels');

it('takes an odd width at 16 and 18 bits', function (Closure $make, int $bits, int $bytes): void {
    [$panel, $spi] = memoryPanel($make);
    $panel->setPixelFormat($bits);
    $spi->forget();

    $panel->transmitFrom(0, 0, [[0x1000, $bytes]], 5, 2);

    expect($spi->wire)->toBe(windowThenMemory(0, 0, 4, 1, [[[0x1000, $bytes]]]));
})->with('memory panels')->with([
    '16-bit, 5×2' => [16, 20],
    '18-bit, 5×2' => [18, 30],
]);

it('refuses spans that hold fewer bytes than the window before any command', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make);

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 200], [0x2000, 55]]))
        ->toThrow(ST77xxException::class, 'ST77xx transmitFrom() needs 256 bytes for its window (row bytes × height), and the spans hold 255.')
        ->and($spi->wire)->toBe([]);
})->with('memory panels');

it('refuses spans that hold more bytes than the window before any command', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make);

    expect(fn () => $panel->transmitFrom(2, 3, [[0x1000, 17]], 4, 2))
        ->toThrow(ST77xxException::class, 'needs 16 bytes for its window (row bytes × height), and the spans hold 17.')
        ->and($spi->wire)->toBe([]);
})->with('memory panels');

it('refuses by name a bus that cannot send from memory', function (Closure $make): void {
    $dc = new FakeOutputPin(1);
    $spi = new FakeSPITransport($dc);
    $panel = $make(new ST77xxSPITransport($spi, $dc, new FakeOutputPin(2)), 2048);

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 256]]))
        ->toThrow(ST77xxException::class, 'ST77xx cannot send pixel bytes from memory: its bus ['.FakeSPITransport::class.'] does not implement '.WritesFromMemory::class.'.');
})->with('memory panels');

it('throws when the bus sends fewer bytes from memory than asked', function (Closure $make): void {
    [$panel, $spi] = memoryPanel($make);
    $spi->refuse_memory = true;

    expect(fn () => $panel->transmitFrom(0, 0, [[0x1000, 256]]))
        ->toThrow(ST77xxException::class, ST77xxException::spiWriteFailed('data', 256, -1)->getMessage());
})->with('memory panels');
