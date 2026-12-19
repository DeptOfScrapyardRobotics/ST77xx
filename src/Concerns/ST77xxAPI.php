<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\Concerns;

use BackedEnum;
use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOpCode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxConfiguration;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\ST77xxDataTransport;

/** The commands the chips share. A setting is written to the chip, then kept in the configuration under its key. */
trait ST77xxAPI
{
    abstract public function config(): ST77xxConfiguration;

    abstract public function transport(): ST77xxDataTransport;

    /** @return array{0: int, 1: int} controller RAM as [columns, rows], in the NORMAL orientation */
    abstract protected static function ramGeometry(): array;

    /** COLMOD's byte for a color depth. */
    abstract protected static function pixelFormatByte(ST77xxColorMode $mode): int;

    /** @return array<string, string> each run-time setting's configuration key, and the method that writes it */
    protected static function settings(): array
    {
        return [
            'display_on' => 'setDisplay',
            'sleep_mode_on' => 'setSleepMode',
            'invert_display' => 'setDisplayInversion',
            'orientation' => 'setOrientation',
            'mad_ctrl' => 'setMADControl',
            'color_mode' => 'setPixelFormat',
        ];
    }

    /**
     * Every run-time setting under its config key: reads come from config(), writes go to the chip and then config().
     *
     * @throws ST77xxException
     */
    public function __get(string $name): mixed
    {
        return match (true) {
            ! isset(static::settings()[$name]) => throw ST77xxException::invalidProperty($name, static::class),
            $name === 'orientation' => $this->config()->get('mad_ctrl')->orientation,
            default => $this->config()->get($name),
        };
    }

    /** @throws ST77xxException */
    public function __set(string $name, mixed $value): void
    {
        $setter = static::settings()[$name] ?? throw ST77xxException::invalidProperty($name, static::class);

        $this->$setter($value);
    }

    /**
     * @param  BackedEnum  $register  one of ST77xxOpCode's cases, or of the chip's own
     * @param  list<int>  $command_data
     */
    protected function sendCommand(BackedEnum $register, array $command_data = []): void
    {
        $this->transport()->command($register->value, $command_data);
    }

    public function softwareReset(): void
    {
        $this->sendCommand(ST77xxOpCode::SOFTWARE_RESET);
    }

    public function setDisplay(bool $on): void
    {
        $this->sendCommand($on ? ST77xxOpCode::TOGGLE_DISPLAY_ON : ST77xxOpCode::TOGGLE_DISPLAY_OFF);
        $this->config()->set('display_on', $on);
    }

    public function displayOn(): void
    {
        $this->setDisplay(true);
    }

    public function displayOff(): void
    {
        $this->setDisplay(false);
    }

    /** Waits out the 120 ms the controller needs after it wakes. */
    public function setSleepMode(bool $on): void
    {
        $this->transport()->batch(function () use ($on): void {
            $this->sendCommand($on ? ST77xxOpCode::ENTER_SLEEP_MODE : ST77xxOpCode::EXIT_SLEEP_MODE);

            if (! $on) {
                $this->transport()->pause(120_000);
            }
        });

        $this->config()->set('sleep_mode_on', $on);
    }

    public function sleepModeOn(): void
    {
        $this->setSleepMode(true);
    }

    public function sleepModeOff(): void
    {
        $this->setSleepMode(false);
    }

    public function setDisplayInversion(bool $on): void
    {
        $this->sendCommand($on ? ST77xxOpCode::DISPLAY_INVERSION_ON : ST77xxOpCode::DISPLAY_INVERSION_OFF);
        $this->config()->set('invert_display', $on);
    }

    /** Normal mode shows the whole panel; partial mode only its partial area. */
    public function setNormalDisplayMode(bool $on): void
    {
        $this->sendCommand($on ? ST77xxOpCode::NORMAL_MODE_ON : ST77xxOpCode::PARTIAL_MODE_ON);
    }

    /** Which way the picture sits. Width, height and offsets turn with it; send the frame again after it. */
    public function setOrientation(ST77xxOrientation $orientation): void
    {
        $this->setMADControl($this->config()->get('mad_ctrl')->turnedTo($orientation));
    }

    public function setMADControl(ST77xxMADControl $control): void
    {
        $this->sendCommand(ST77xxOpCode::MEMORY_ACCESS_CONTROL, [$control->toByte()]);
        $this->turnWindow($this->config()->get('mad_ctrl')->orientation, $control->orientation);
        $this->config()->set('mad_ctrl', $control);
    }

    /** @throws ST77xxException for a depth other than 12, 16 or 18 */
    public function setPixelFormat(ST77xxColorMode|int $color_mode): void
    {
        $color_mode = is_int($color_mode) ? ST77xxColorMode::ofDepth($color_mode) : $color_mode;

        $this->sendCommand(ST77xxOpCode::SET_PIXEL_FORMAT, [static::pixelFormatByte($color_mode)]);
        $this->config()->set('color_mode', $color_mode);
    }

    /** Column and row window in panel coordinates; the configured offsets are added here. */
    public function setAddressWindow(int $x, int $y, int $width, int $height): void
    {
        $x += $this->config()->get('x_offset');
        $y += $this->config()->get('y_offset');

        $this->transport()->batch(function () use ($x, $y, $width, $height): void {
            $this->sendCommand(ST77xxOpCode::SET_COLUMN_ADDRESS, static::addresses($x, $x + $width - 1));
            $this->sendCommand(ST77xxOpCode::SET_ROW_ADDRESS, static::addresses($y, $y + $height - 1));
        });
    }

    /** @return list<int> two 16-bit addresses, high byte first */
    private static function addresses(int $first, int $last): array
    {
        return [$first >> 8 & 0xFF, $first & 0xFF, $last >> 8 & 0xFF, $last & 0xFF];
    }

    /**
     * Keeps width, height and the offsets on the same glass when the orientation changes. The glass sits still in
     * controller RAM: its columns and rows are found there under the old orientation, then addressed under the new one.
     */
    private function turnWindow(ST77xxOrientation $from, ST77xxOrientation $to): void
    {
        $config = $this->config();
        [$ram_columns, $ram_rows] = static::ramGeometry();
        $across = [$config->get('x_offset'), $config->get('width')];
        $down = [$config->get('y_offset'), $config->get('height')];

        // MX always mirrors RAM columns and MY always RAM rows, whichever of them MV puts across the picture.
        $mirror = fn (array $span, bool $mirrored, int $length): array => $mirrored ? [$length - $span[1] - $span[0], $span[1]] : $span;

        [$columns, $rows] = $from->exchangesAxes() ? [$down, $across] : [$across, $down];
        $columns = $mirror($columns, $from->reversesColumns() !== $to->reversesColumns(), $ram_columns);
        $rows = $mirror($rows, $from->reversesRows() !== $to->reversesRows(), $ram_rows);
        [$across, $down] = $to->exchangesAxes() ? [$rows, $columns] : [$columns, $rows];

        $config->set('x_offset', $across[0]);
        $config->set('width', $across[1]);
        $config->set('y_offset', $down[0]);
        $config->set('height', $down[1]);
    }
}
