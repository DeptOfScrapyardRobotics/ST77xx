<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\Concerns;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\ST77xxDataTransport;
use Surface\NutsAndBolts\FormatSpec;

/** TransmitsFromMemory for the ST77xx family: RAMWR is 0x2C on the ST7735, ST7789 and ST7796 alike. */
trait ST77xxMemoryWrites
{
    abstract public function transport(): ST77xxDataTransport;

    abstract public function formatSpec(): FormatSpec;

    abstract public function width(): int;

    abstract public function height(): int;

    abstract public function setAddressWindow(int $x, int $y, int $width, int $height): void;

    /**
     * Write the bytes at [address, length] spans, packed per formatSpec(),
     * into the rectangle at (x, y): CASET and RASET, RAMWR, then the spans as
     * data through the transport. No byte passes through PHP: spans are only
     * cut by address. The width must be a whole number of the format's column
     * units, and the spans must hold exactly rowBytes(width) × height bytes;
     * either is refused before a command goes out. The memory must stay valid
     * until this returns.
     *
     * @param  list<array{0: int, 1: int}>  $spans
     *
     * @throws ST77xxException when the window or the byte count is wrong, the bus cannot send from memory, or a write falls short
     */
    public function transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $width = $frame_width ?? $this->width();
        $height = $frame_height ?? $this->height();
        $spec = $this->formatSpec();
        $unit = $spec->granularity()[0];

        if ($width % $unit !== 0) {
            throw ST77xxException::windowNotWholePixels($width, $unit, $spec->describe());
        }

        $expected = $spec->rowBytes($width) * $height;
        $given = array_sum(array_column($spans, 1));

        if ($given !== $expected) {
            throw ST77xxException::wrongByteCount($expected, $given);
        }

        $this->setAddressWindow($origin_x, $origin_y, $width, $height);
        $this->transport()->command(0x2C);
        $this->transport()->dataFrom($spans);
    }
}
