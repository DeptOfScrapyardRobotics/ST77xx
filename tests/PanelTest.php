<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PipeablePanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\RefreshesOnCommand;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;

dataset('chips', [ST7735::class, ST7789::class, ST7796::class]);

it('is a panel that states its layout, switches, takes memory and pipes, and needs no refresh', function (string $chip): void {
    [$panel, $spi] = st77xxPanel($chip);

    expect($panel)->toBeInstanceOf(StatesLayout::class)
        ->toBeInstanceOf(Switchable::class)
        ->toBeInstanceOf(TransmitsFromMemory::class)
        ->toBeInstanceOf(PipeablePanel::class)
        ->not->toBeInstanceOf(RefreshesOnCommand::class)
        ->and($panel->layout())->toBe(PanelLayout::RGB565_HIGH_BYTE_FIRST)
        ->and($panel->pixelBus())->toBe($spi);
})->with('chips');

it('writes bytes into a window, the offsets added', function (string $chip): void {
    [$panel, $spi] = st77xxPanel($chip, ['width' => 100, 'height' => 100, 'x_offset' => 2, 'y_offset' => 20]);

    $panel->transmit(10, 20, [0xF8, 0x00, 0x07, 0xE0], 2, 1);

    expect($spi->commands())->toBe([...st77xxWindow(12, 40, 13, 40), [0x2C, [0xF8, 0x00, 0x07, 0xE0]]]);
})->with('chips');

it('addresses past 255', function (): void {
    [$panel, $spi] = st77xxPanel(ST7796::class);

    $panel->transmit(300, 200, [0xFF, 0xFF], 1, 1);

    expect($spi->commands())->toBe([...st77xxWindow(300, 200, 300, 200), [0x2C, [0xFF, 0xFF]]]);
});

it('opens a window and leaves DC high for the pixels to come', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class);

    $panel->openWindow(10, 20, 100, 50);
    $panel->pixelBus()->writeFrom([[0x1000, 10000]]);

    expect($spi->wire)->toBe([
        ['cmd', [0x2A]], ['data', [0, 10, 0, 109]],
        ['cmd', [0x2B]], ['data', [0, 20, 0, 69]],
        ['cmd', [0x2C]],
        ['memory', [[0x1000, 10000]]],
    ]);
});

it('fills in the color mode it runs in', function (string $chip, int $bits, array $pixels): void {
    [$panel, $spi] = st77xxPanel($chip, ['width' => 2, 'height' => 2]);
    $panel->setPixelFormat($bits);
    $spi->forget();

    $panel->fill(0xFF, 0x80, 0x10);

    expect($spi->commands())->toBe([...st77xxWindow(0, 0, 1, 1), [0x2C, $pixels]]);
})->with([
    'ST7735, 12-bit' => [ST7735::class, 12, [0xF8, 0x1F, 0x81, 0xF8, 0x1F, 0x81]],
    'ST7789, 12-bit' => [ST7789::class, 12, [0xF8, 0x1F, 0x81, 0xF8, 0x1F, 0x81]],
    'ST7735, 16-bit' => [ST7735::class, 16, [0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02]],
    'ST7789, 16-bit' => [ST7789::class, 16, [0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02]],
    'ST7796, 16-bit' => [ST7796::class, 16, [0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02]],
    'ST7735, 18-bit' => [ST7735::class, 18, [0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10]],
    'ST7789, 18-bit' => [ST7789::class, 18, [0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10]],
    'ST7796, 18-bit' => [ST7796::class, 18, [0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10]],
]);

it('states the layout of each color mode', function (string $chip, int $bits, int $byte, PanelLayout $layout): void {
    [$panel, $spi] = st77xxPanel($chip);

    $panel->setPixelFormat($bits);

    expect($spi->commands())->toBe([[0x3A, [$byte]]])->and($panel->layout())->toBe($layout);
})->with([
    [ST7735::class, 12, 0x03, PanelLayout::RGB444_PACKED],
    [ST7735::class, 18, 0x06, PanelLayout::RGB666_PADDED],
    [ST7789::class, 12, 0x53, PanelLayout::RGB444_PACKED],
    [ST7789::class, 18, 0x66, PanelLayout::RGB666_PADDED],
    [ST7796::class, 18, 0x66, PanelLayout::RGB666_PADDED],
]);

it('refuses a color depth the chip does not take', function (): void {
    [$st7789, $spi] = st77xxPanel(ST7789::class);
    [$st7796, $wide] = st77xxPanel(ST7796::class);

    expect(fn () => $st7789->setPixelFormat(24))->toThrow(ST77xxException::class, 'no 24-bit color mode')
        ->and(fn () => $st7796->setPixelFormat(12))->toThrow(ST77xxException::class, 'ST7796 has no 12-bit color mode')
        ->and([$spi->wire, $wide->wire])->toBe([[], []])
        ->and($st7796->color_mode)->toBe(ST77xxColorMode::COLOR16);
});

it('reads and writes its settings through properties', function (string $chip): void {
    [$panel, $spi] = st77xxPanel($chip, ['bgr' => false]);

    $panel->display_on = false;
    $panel->sleep_mode_on = true;
    $panel->invert_display = true;
    $panel->orientation = ST77xxOrientation::MIRRORED_LEFT_RIGHT;

    expect($spi->commands())->toBe([[0x28, []], [0x10, []], [0x21, []], [0x36, [0x40]]])
        ->and([$panel->display_on, $panel->sleep_mode_on, $panel->invert_display])->toBe([false, true, true])
        ->and($panel->orientation)->toBe(ST77xxOrientation::MIRRORED_LEFT_RIGHT)
        ->and($panel->mad_ctrl)->toEqual(new ST77xxMADControl(ST77xxOrientation::MIRRORED_LEFT_RIGHT))
        ->and(fn () => $panel->nope)->toThrow(ST77xxException::class, "Invalid property 'nope'")
        ->and(fn () => $panel->nope = 1)->toThrow(ST77xxException::class, "Invalid property 'nope'");
})->with('chips');

it('sends an ST7789\'s gamma voltage as one value over its three registers', function (): void {
    [$panel, $spi] = st77xxPanel(ST7789::class);

    $panel->gamma_voltage = new ST7789GammaVoltage(amplitude: 0x0B, offset: 0x22);

    expect($spi->commands())->toBe([[0xC2, [0x01, 0xFF]], [0xC3, [0x0B]], [0xC4, [0x22]]])
        ->and($panel->gamma_voltage->amplitudeVolts())->toBe(4.1)
        ->and($panel->gamma_voltage->offsetVolts())->toBe(0.05);
});

it('unlocks an ST7796\'s own registers around a change to one', function (): void {
    [$panel, $spi] = st77xxPanel(ST7796::class);

    $panel->v_com = new ST7796VCOM(28);

    expect($spi->commands())->toBe([[0xF0, [0xC3]], [0xF0, [0x96]], [0xC5, [28]], [0xF0, [0x3C]], [0xF0, [0x69]]])
        ->and($panel->v_com->volts())->toBe(1.0);
});

it('releases DC and RST on close', function (): void {
    [$transport, , $dc, $rst] = st77xxWire();

    (new ST7789($transport, new \DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789Configuration))->close();

    expect($dc->closed())->toBeTrue()->and($rst->closed())->toBeTrue();
});

it('roots its exception at the framework\'s circuit exception', function (): void {
    expect(ST77xxException::invalidProperty('x', 'y'))->toBeInstanceOf(CircuitException::class);
});
