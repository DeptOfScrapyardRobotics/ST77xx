<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx;

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use ReflectionMethod;
use ReflectionParameter;

/**
 * A panel's geometry and settings; each chip adds its own registers. Width, height and the offsets describe the
 * picture as the configured orientation shows it. A setting the panel can change at run time is also a magic property
 * on the panel under the same key.
 */
abstract class ST77xxConfiguration
{
    protected bool $display_on = false;

    protected bool $sleep_mode_on = false;

    /**
     * @param  int  $x_offset  controller columns left of the glass, in the configured orientation
     * @param  int  $y_offset  controller rows above it
     *
     * @throws ST77xxException for a value the chip has no place for
     */
    public function __construct(
        protected int $width,
        protected int $height,
        protected int $x_offset,
        protected int $y_offset,
        protected int $max_packet_size,
        protected ST77xxMADControl $mad_ctrl,
        protected ST77xxColorMode $color_mode,
        protected bool $invert_display,
    ) {
        ST77xxException::ensureBetween('width', $width, 1, 0xFFFF);
        ST77xxException::ensureBetween('height', $height, 1, 0xFFFF);
        ST77xxException::ensureBetween('x_offset', $x_offset, 0, 0xFFFF);
        ST77xxException::ensureBetween('y_offset', $y_offset, 0, 0xFFFF);
    }

    /**
     * Built from a config entry's `panel` array: constructor arguments by name.
     *
     * @param  array<string, mixed>  $panel
     *
     * @throws ST77xxException for a key the constructor does not take
     */
    public static function fromArray(array $panel): static
    {
        $known = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName(),
            (new ReflectionMethod(static::class, '__construct'))->getParameters(),
        );

        foreach (array_keys($panel) as $key) {
            if (! in_array($key, $known, true)) {
                throw ST77xxException::invalidProperty((string) $key, static::class);
            }
        }

        return new static(...$panel);
    }

    public function get(string $var): mixed
    {
        return property_exists($this, $var) ? $this->$var : throw ST77xxException::invalidProperty($var, static::class);
    }

    public function set(string $var, mixed $value): void
    {
        if (! property_exists($this, $var)) {
            throw ST77xxException::invalidProperty($var, static::class);
        }

        $this->$var = $value;
    }
}
