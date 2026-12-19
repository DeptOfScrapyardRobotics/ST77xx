<?php

use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\ST7735;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;

/*
| The file format is the one panel-mipi-dbi.c reads: magic, version, then opcode, count, parameters.
*/

/** @return list<array{0: int, 1: list<int>}> the file's commands, walked as the kernel walks them */
function firmwareCommands(string $file): array
{
    $commands = [];

    for ($at = 16; $at < strlen($file); $at += 2 + $count) {
        $count = ord($file[$at + 1]);
        $commands[] = [ord($file[$at]), array_values(unpack('C*', substr($file, $at + 2, $count)) ?: [])];
    }

    return $commands;
}

it('writes the file that lit the pi0 hat, without the reset the kernel does itself', function (): void {
    $file = ST7789::kernelFirmware([
        'width' => 240, 'height' => 240, 'x_offset' => 80, 'orientation' => ST77xxOrientation::ROTATED_270,
    ]);

    expect(bin2hex($file))->toBe(
        '4d49504920444249000000000000000128001100000178'
        .'3601a03a0155b2050c0c003333b70135bb0119c0012cc20201ffc30112c40120c6010fd002a4a1'
        .'e00ed0040d11132b3f544c180d0b1f23e10ed0040c11132c3f44512f1f1f2023210013002900'
    );
});

it('writes what each chip sends on its own bus', function (string $chip): void {
    [$transport, $spi] = st77xxWire();
    new $chip($transport, "{$chip}Configuration"::fromArray([]), boot_now: true);

    $sent = array_values(array_filter(firmwareCommands($chip::kernelFirmware()), fn (array $command): bool => $command[0] !== 0));

    expect($sent)->toBe($spi->commands());
})->with([ST7735::class, ST7789::class, ST7796::class]);

it('refuses a depth the kernel driver does not send', function (): void {
    ST7789::kernelFirmware(['color_mode' => ST77xxColorMode::COLOR18]);
})->throws(ST77xxException::class, 'configured for 18-bit');
