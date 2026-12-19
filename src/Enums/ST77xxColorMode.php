<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\Enums;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;

/** The color depth of the bytes the panel is sent: COLMOD's control interface field, bits 2-0. */
enum ST77xxColorMode: int
{
    case COLOR12 = 0b011;
    case COLOR16 = 0b101;
    case COLOR18 = 0b110;

    /** @throws ST77xxException for a depth the chips do not take */
    public static function ofDepth(int $bits): self
    {
        return match ($bits) {
            12 => self::COLOR12,
            16 => self::COLOR16,
            18 => self::COLOR18,
            default => throw ST77xxException::invalidColorMode($bits),
        };
    }

    public function bitsPerPixel(): int
    {
        return match ($this) {
            self::COLOR12 => 12,
            self::COLOR16 => 16,
            self::COLOR18 => 18,
        };
    }

    public function layout(): PanelLayout
    {
        return match ($this) {
            self::COLOR12 => PanelLayout::RGB444_PACKED,
            self::COLOR16 => PanelLayout::RGB565_HIGH_BYTE_FIRST,
            self::COLOR18 => PanelLayout::RGB666_PADDED,
        };
    }

    /** The fewest pixels that fill whole bytes: a row is a whole number of these. */
    public function pixelsPerUnit(): int
    {
        return $this === self::COLOR12 ? 2 : 1;
    }

    public function bytesPerUnit(): int
    {
        return $this === self::COLOR16 ? 2 : 3;
    }

    /** One unit of a solid color given as 8-bit channels, each scaled down to the depth. */
    public function unitOf(int $red, int $green, int $blue): string
    {
        [$r, $g, $b] = [$red >> 4, $green >> 4, $blue >> 4];

        return match ($this) {
            self::COLOR12 => pack('C3', $r << 4 | $g, $b << 4 | $r, $g << 4 | $b),
            self::COLOR16 => pack('n', $red >> 3 << 11 | $green >> 2 << 5 | $blue >> 3),
            self::COLOR18 => pack('C3', $red & 0xFC, $green & 0xFC, $blue & 0xFC),
        };
    }
}
