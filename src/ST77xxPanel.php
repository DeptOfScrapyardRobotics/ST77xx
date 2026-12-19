<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx;

use Closure;
use DeptOfScrapyardRobotics\Displays\ST77xx\Concerns\ConjuresOverSPI;
use DeptOfScrapyardRobotics\Displays\ST77xx\Concerns\ST77xxAPI;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOpCode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\KernelFirmwareTransport;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\ST77xxDataTransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PipeablePanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * What the ST7735, ST7789 and ST7796 share: windows, pixels, color depth and orientation. A chip adds its own
 * registers and boot order. Pixels go out as layout() says; conjure('st7789') or the spi() factory builds a wired,
 * booted panel from config.
 */
abstract class ST77xxPanel extends Bootable implements PipeablePanel, StatesLayout, Switchable, TransmitsFromMemory
{
    use ConjuresOverSPI;
    use ST77xxAPI;

    public function __construct(
        protected readonly ST77xxDataTransport $transport,
        protected ST77xxConfiguration $props,
        bool $boot_now = false,
    ) {
        parent::__construct($boot_now);
    }

    /**
     * This chip's boot sequence as the file the kernel's panel-mipi-dbi driver loads from /lib/firmware, for a panel
     * the kernel drives. Nothing is opened or sent.
     *
     * @param  array<string, mixed>  $panel  the configuration's arguments by name, as in a config entry
     *
     * @throws ST77xxException for a setting the chip has no place for, or a depth other than 16-bit
     */
    public static function kernelFirmware(array $panel = []): string
    {
        $config = static::configurationClass()::fromArray($panel);
        $mode = $config->get('color_mode');

        if ($mode !== ST77xxColorMode::COLOR16) {
            throw ST77xxException::kernelFirmwareDepth($mode->bitsPerPixel());
        }

        $firmware = new KernelFirmwareTransport;
        new static($firmware, $config, boot_now: true);

        return $firmware->file();
    }

    public function width(): int
    {
        return $this->props->get('width');
    }

    public function height(): int
    {
        return $this->props->get('height');
    }

    public function layout(): PanelLayout
    {
        return $this->props->get('color_mode')->layout();
    }

    public function transport(): ST77xxDataTransport
    {
        return $this->transport;
    }

    public function config(): ST77xxConfiguration
    {
        return $this->props;
    }

    /** Release DC and RST; the bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->transport->close();
    }

    /**
     * Write bytes into the rectangle at (x, y), row by row, as layout() says.
     *
     * @throws ST77xxException when the window or the byte count is wrong, before anything is sent; or the bus refuses
     */
    public function transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $this->sendWindow($origin_x, $origin_y, $frame_width, $frame_height, count($raw_data), fn () => $this->transport->data($raw_data));
    }

    /**
     * transmit(), with the bytes read at [address, length] spans. No byte passes through PHP. The memory must stay
     * valid until this returns.
     *
     * @param  list<array{0: int, 1: int}>  $spans
     *
     * @throws ST77xxException as transmit(), and when the bus cannot send from memory
     */
    public function transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $this->sendWindow($origin_x, $origin_y, $frame_width, $frame_height, array_sum(array_column($spans, 1)), fn () => $this->transport->dataFrom($spans));
    }

    /**
     * The whole panel in one color, given as 8-bit channels and scaled to the color mode.
     *
     * @throws ST77xxException for a channel outside 0 to 255, or when the bus refuses
     */
    public function fill(int $red, int $green, int $blue): void
    {
        foreach (['red' => $red, 'green' => $green, 'blue' => $blue] as $channel => $value) {
            ST77xxException::ensureBetween($channel, $value, 0, 0xFF);
        }

        $mode = $this->props->get('color_mode');
        $units = (int) ceil($this->width() * $this->height() / $mode->pixelsPerUnit());

        $this->transport->batch(function () use ($mode, $units, $red, $green, $blue): void {
            $this->startWindow(0, 0, $this->width(), $this->height());
            $this->transport->data(str_repeat($mode->unitOf($red, $green, $blue), $units));
        });
    }

    /** Set the window, start the memory write and leave DC high: the next bytes on pixelBus() fill the window row by row. */
    public function openWindow(int $x, int $y, int $width, int $height): void
    {
        $this->transport->batch(function () use ($x, $y, $width, $height): void {
            $this->startWindow($x, $y, $width, $height);
            $this->transport->beginData();
        });
    }

    public function pixelBus(): ?WritesFromMemory
    {
        return $this->transport->memoryBus();
    }

    private function startWindow(int $x, int $y, int $width, int $height): void
    {
        $this->setAddressWindow($x, $y, $width, $height);
        $this->sendCommand(ST77xxOpCode::WRITE_MEMORY_START);
    }

    /**
     * The window and its bytes as one transaction.
     *
     * @param  Closure(): void  $send
     */
    private function sendWindow(int $x, int $y, ?int $width, ?int $height, int $given, Closure $send): void
    {
        $width ??= $this->width();
        $height ??= $this->height();

        if ($x < 0 || $y < 0 || $width < 1 || $height < 1 || $x + $width > $this->width() || $y + $height > $this->height()) {
            throw ST77xxException::windowOutsidePanel($x, $y, $width, $height);
        }

        $mode = $this->props->get('color_mode');

        if ($width % $mode->pixelsPerUnit() !== 0) {
            throw ST77xxException::windowNotWholeUnits($width, $mode->pixelsPerUnit(), $mode->bitsPerPixel());
        }

        $expected = intdiv($width, $mode->pixelsPerUnit()) * $mode->bytesPerUnit() * $height;

        if ($given !== $expected) {
            throw ST77xxException::wrongByteCount($expected, $given);
        }

        $this->transport->batch(function () use ($x, $y, $width, $height, $send): void {
            $this->startWindow($x, $y, $width, $height);
            $send();
        });
    }
}
