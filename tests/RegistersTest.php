<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxGamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Amplifiers;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Gamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735GateSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735PartialFrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GateVoltages;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789LCMControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789Porches;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DisplayFunction;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DriverCurrents;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796OutputTiming;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

it('reads a one-byte register back as it was written', function (string $register, int $byte): void {
    expect($register::fromByte($byte)->toByte())->toBe($byte);
})->with([
    [ST77xxMADControl::class, 0xBC],
    [ST7735InversionControl::class, 0x05],
    [ST7735GateSupply::class, 0x4A],
    [ST7735VCOM::class, 0x1E],
    [ST7789GateVoltages::class, 0x53],
    [ST7789VCOM::class, 0x2B],
    [ST7789LCMControl::class, 0x55],
    [ST7789FrameRate::class, 0xEA],
    [ST7796InversionControl::class, 0x02],
    [ST7796GammaVoltage::class, 0x13],
    [ST7796DriverCurrents::class, 0xAD],
    [ST7796VCOM::class, 0x2A],
]);

it('reads a register of several bytes back as it was written', function (string $register, array $bytes): void {
    expect($register::fromBytes($bytes)->toBytes())->toBe($bytes);
})->with([
    [ST7735FrameRate::class, [0x05, 0x3A, 0x3B]],
    [ST7735PartialFrameRate::class, [0x05, 0x3A, 0x3B, 0x01, 0x2C, 0x2D]],
    [ST7735AnalogSupply::class, [0xA8, 0x08, 0x84]],
    [ST7735Amplifiers::class, [0x8D, 0x6A]],
    [ST7735Gamma::class, range(0x10, 0x1F)],
    [ST7789Porches::class, [0x0C, 0x0D, 0x01, 0x34, 0x56]],
    [ST7789AnalogSupply::class, [0xA4, 0x52]],
    [ST7796DisplayFunction::class, [0x80, 0x62, 0x27]],
    [ST7796OutputTiming::class, [0x40, 0x8A, 0x00, 0x00, 0x25, 0x1A, 0xA6, 0x33]],
    [ST77xxGamma::class, [0xD0, 0x08, 0x11, 0x08, 0x0C, 0x15, 0x39, 0x33, 0x50, 0x36, 0x13, 0x14, 0x29, 0x2D]],
]);

it('says how fast a frame rate register refreshes the glass', function (): void {
    expect(round((new ST7789FrameRate(15))->hertz()))->toBe(59.0)
        ->and(round((new ST7735FrameRate(1, 44, 45))->hertz(160)))->toBe(81.0);
});

it('refuses a value its field has no room for', function (Closure $build, string $message): void {
    expect($build)->toThrow(ST77xxException::class, $message);
})->with([
    'ST7735 frame rate' => [fn () => new ST7735FrameRate(line_period: 16), 'line period 16 is outside 0 to 15'],
    'ST7735 gamma' => [fn () => ST7735Gamma::fromBytes(array_fill(0, 16, 0x40)), 'is outside 0 to 63'],
    'ST7789 porch' => [fn () => new ST7789Porches(idle_back: 0), 'idle back porch 0 is outside 1 to 15'],
    'ST7796 rows' => [fn () => new ST7796DisplayFunction(driven_rows: 317), 'driven rows 317 must be a multiple of 8'],
    'gamma count' => [fn () => ST77xxGamma::fromBytes([0xD0]), 'gamma takes 14 bytes, and was given 1'],
    'gamma field' => [fn () => ST77xxGamma::fromBytes(array_fill(0, 14, 0xFF)), 'is outside'],
]);
