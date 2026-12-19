# st77xx

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/st77xx.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/st77xx)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/st77xx.svg)](LICENSE)

Drive ST7735, ST7789 and ST7796 color TFT displays from PHP over SPI, using the ScrapyardIO GPIO framework.

`dept-of-scrapyard-robotics/st77xx` boots each controller with its datasheet init sequence and writes frames into its RAM, whole or a window at a time. Describe the wiring in a config file, ask the circuit catalog for the panel, and send it bytes packed the way its `layout()` says, as a list or straight from memory. Orientation, color mode, inversion and every power, gamma and timing register are typed settings.

```
ext-chardev, ext-gpiod / ext-ftdi      1:1 kernel, libgpiod and libftdi calls
  → microscrap/scrapyard-linux | -ftdi   the `native` and `ftdi` drivers
    → scrapyard-io/framework             protocol managers, transactions, the circuit catalog
      → dept-of-scrapyard-robotics/st77xx   ← this package
```

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/spi`, `gpio/digital`, `gpio/integrated-circuits`)
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

No graphics package is needed.

## Installation

```bash
composer require dept-of-scrapyard-robotics/st77xx
```

The service provider is discovered automatically. It merges the package's wiring config under `circuits.st7735`, `circuits.st7789` and `circuits.st7796`, and registers all three controllers with the circuit catalog. To publish the configs into your app, run:

```bash
php computer vendor:publish --tag=st77xx-config
```

That writes `config/circuits/st7735.php`, `st7789.php` and `st7796.php`, each with `driver => 'none'` until you fill in your bench.

## Quick start

A 480×320 ST7796 on a Raspberry Pi's SPI bus 0, chip select CE0, DC on GPIO22 and RST on GPIO24:

```php
// config/circuits/st7796.php
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'native',
            'device' => 0,
            'chip_select' => 0,
            'speed' => 10_000_000,
            'dc' => ['driver' => 'native', 'device' => 0, 'pin' => 22],
            'rst' => ['driver' => 'native', 'device' => 0, 'pin' => 24],
            'panel' => ['width' => 480, 'height' => 320],
        ],
    ],
];
```

```php
$panel = app('circuit')->conjure('st7796');   // connected, reset and booted

$panel->fill(0, 0, 255);                       // solid blue

// 16-bit, high byte first: a magenta 64×64 block in the middle
$magenta = array_merge(...array_fill(0, 64 * 64, [0xF8, 0x1F]));
$panel->transmit(208, 128, $magenta, 64, 64);
```

On a Raspberry Pi 5 at 10 MHz the panel boots in about 270 ms and takes a full 480×320 frame (307,200 bytes) in about 250 ms; 246 ms of that is the wire.

## Connecting

`conjure('st7789')` reads `circuits.st7789`, picks `default_config` (or the config you name), and calls the controller's `spi()` factory with that entry's keys. You can call `spi()` directly too. Either way you get a booted panel unless you pass `boot_now: false`.

A 240×320 ST7789 on an FT232H, chip select on GPIO0 (D4), DC on GPIO1 (D5), RST on GPIO2 (D6):

```php
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\ST7789;

$panel = ST7789::spi(
    'ftdi', 'ft232h',
    dc: ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 1],
    rst: ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 2],
    chip_select: 0,
    panel: ['width' => 240, 'height' => 320],
);
```

A bus or pin device that isn't connected yet is connected by the factory. One your app already connected is shared as it is, so the panel can sit on a bus with other chips. The factory opens an unconnected bus in `mode` (0 by default) and refuses a bus your app already opened in a different mode. It sets this chip select's clock to `speed`, 10 MHz by default, whatever the bus runs at. DC and RST are opened after the bus, so on an FT232H they ride the same USB context as its SPI engine. The FT232H's `chip_select` numbers are its GPIO pins: 0–3 are D4–D7, 4–11 are C0–C7.

### Building the transport yourself

```php
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\ST7796Configuration;
use DeptOfScrapyardRobotics\Displays\ST77xx\Transports\ST77xxSPITransport;

$spi = app('gpio.spi')->driver('native')->connectTo(0)->mode(0)->speed(10_000_000)->register()->device(0, 0);
$pins = app('gpio.digital')->driver('native')->connectTo(0)->register();

$panel = new ST7796(new ST77xxSPITransport($spi, $pins->output(0, 22), $pins->output(0, 24)), new ST7796Configuration, boot_now: true);
```

## Panel configuration

A config entry's `panel` array, or the chip's configuration class (`new ST7789Configuration(...)`), sets the geometry and the values the boot sequence writes. Every key is optional; the defaults send the init sequence the chip's vendors publish. An unknown key throws, naming it.

Shared by all three:

| Key | Meaning |
|---|---|
| `width`, `height` | panel size, as `orientation` shows it |
| `x_offset`, `y_offset` | where the glass starts in controller memory, in that orientation |
| `orientation` | `ST77xxOrientation` |
| `bgr` | the glass has its blue and red filters swapped |
| `refresh_bottom_to_top`, `refresh_right_to_left` | the order the glass is refreshed in; the picture does not move |
| `color_mode` | `ST77xxColorMode`: `COLOR12`, `COLOR16` (the default) or `COLOR18` |
| `invert_display` | display inversion at boot |
| `max_packet_size` | largest data write, in bytes |
| `gamma_positive`, `gamma_negative` | `ST77xxGamma`, or `ST7735Gamma` on the ST7735 |

| Chip | Defaults | Its own registers |
|---|---|---|
| ST7735 | 128×128, `ROTATED_180`, `bgr`, not inverted | `frame_rate`, `idle_frame_rate`, `partial_frame_rate`, `inversion_control`, `analog_supply`, `gate_supply`, `amplifiers`, `idle_amplifiers`, `partial_amplifiers`, `v_com` |
| ST7789 | 240×240, `NORMAL`, inverted | `porches`, `gate_voltages`, `v_com`, `lcm_control`, `gamma_voltage`, `frame_rate`, `analog_supply` |
| ST7796 | 480×320, `TRANSPOSED`, `bgr`, not inverted | `inversion_control`, `display_function`, `output_timing`, `gamma_voltage`, `driver_currents`, `v_com` |

Each register is an object from that chip's `Breakouts` namespace, with fields named for what they do. `fromByte()` or `fromBytes()` reads one from the numbers in a vendor's init code:

```php
new ST7789Configuration(
    v_com: ST7789VCOM::fromByte(0x2B),
    frame_rate: new ST7789FrameRate(line_period: 15),   // ->hertz() says 59
    gamma_positive: ST77xxGamma::fromBytes([0xD0, 0x08, 0x11, 0x08, 0x0C, 0x15, 0x39, 0x33, 0x50, 0x36, 0x13, 0x14, 0x29, 0x2D]),
);
```

The ST7796 ignores writes to its own registers until they are unlocked. Its setters do that, and `unlocked()` groups several under one unlock.

### Orientation

`ST77xxOrientation` is the eight ways the picture can sit: `NORMAL`, `ROTATED_90`, `ROTATED_180`, `ROTATED_270`, `MIRRORED_LEFT_RIGHT`, `MIRRORED_TOP_BOTTOM`, `TRANSPOSED` and `TRANSPOSED_180`. `NORMAL` is the chip's own order after reset; which one reads upright depends on how the glass sits on its board.

```php
$panel->orientation = ST77xxOrientation::ROTATED_90;

$panel->width();   // 320 on a 240×320 panel
```

Width, height and offsets turn with the picture, so every window matches what the panel now shows. Send the frame again after a turn.

### Offsets

Some panels show only part of the controller's memory. A 135×240 ST7789 sits 52 columns and 40 rows in:

```php
new ST7789Configuration(width: 135, height: 240, x_offset: 52, y_offset: 40, orientation: ST77xxOrientation::ROTATED_180);
```

The offsets are added to every window. Turning that panel to `ROTATED_270` puts its window at (40, 53), and to `NORMAL` at (53, 40). A panel that fills its controller's memory, such as a 240×320 ST7789, keeps zero offsets in every orientation.

## Drawing

`layout()` says how the bytes are packed, and changes with `color_mode`. Rows run top to bottom and pixels left to right:

| Mode | `layout()` | Packing |
|---|---|---|
| 12-bit | `PanelLayout::RGB444_PACKED` | two pixels in three bytes; not on the ST7796 |
| 16-bit | `PanelLayout::RGB565_HIGH_BYTE_FIRST` | two bytes a pixel |
| 18-bit | `PanelLayout::RGB666_PADDED` | three bytes a pixel, each channel in the top six bits |

`transmit($x, $y, $bytes, $width, $height)` writes those bytes into the rectangle at `($x, $y)`. Width and height default to the whole panel. The window must fit on the panel and the bytes must fill it exactly, with an even width in 12-bit color; anything else is refused before a byte goes out. To redraw part of the screen, send only that window:

```php
$panel->transmit(208, 128, $magenta, 64, 64);   // 64 × 64 pixels × 2 bytes
```

The window and its bytes go out as one transaction, in packets of `max_packet_size` bytes.

`fill($red, $green, $blue)` paints the whole panel one color. Channels are 0 to 255, scaled to the color mode in force.

Measured in 16-bit color:

| | FT232H at 30 MHz, 240×240 | Pi 5 at 10 MHz, 480×320 |
|---|---|---|
| Boot | 300 ms | 267 ms |
| `fill()` | 36 ms | 249 ms |
| Full frame, from memory | 37 ms | 249 ms |
| 64×64 window | 2.9 ms | 6.9 ms |

About 260 ms of a boot is the waits the chip needs after a reset and after waking.

### From memory

`transmitFrom($x, $y, $spans, $width, $height)` takes the same bytes as `transmit()`, already in memory in this process, as `[address, length]` spans. No PHP string or array holds them. Both adapters can send from memory; a bus that can't is refused with `busCannotSend()` before anything goes out. The memory must stay valid until the call returns.

```php
// $address holds a 480×320 frame at 16-bit: 307,200 bytes
$panel->transmitFrom(0, 0, [[$address, 480 * 320 * 2]]);
```

### Piping

`openWindow($x, $y, $width, $height)` sets the window, starts the memory write and leaves DC high. The window's bytes then go out on `pixelBus()`, the SPI connection itself:

```php
$panel->openWindow(0, 0, 480, 320);
$panel->pixelBus()->writeFrom([[$address, 480 * 320 * 2]]);
```

`pixelBus()` is `null` when the connection can't send from memory.

## A panel the Linux kernel drives

Linux's `panel-mipi-dbi` driver can own the panel instead, which gives it a DRM connector and a `/dev/fbN`. It loads the panel's start-up commands from a file, and `kernelFirmware()` writes that file from the same boot sequence this package sends. Nothing is opened or sent.

```php
file_put_contents('panel.bin', ST7789::kernelFirmware([
    'width' => 240,
    'height' => 240,
    'x_offset' => 80,
    'orientation' => ST77xxOrientation::ROTATED_270,
]));
```

Install it as `/lib/firmware/panel.bin`, and name the panel's pins, size and offsets in `/boot/firmware/config.txt`:

```ini
dtoverlay=mipi-dbi-spi,spi0-0,speed=32000000,write-only
dtparam=width=240,height=240,x-offset=80
dtparam=reset-gpio=27,dc-gpio=25,backlight-gpio=24
```

- The kernel driver owns the bus then: this package cannot drive the panel until those lines are gone and the machine has rebooted.
- The file carries no window, so the overlay's `x-offset` and `y-offset` must match the panel's.
- The kernel sends 16-bit color. Another `color_mode` is refused.

## Settings

Every setting that can change on a running panel is a property under its configuration key. Reading it returns what the driver last wrote, and assigning it writes the chip and then the configuration:

```php
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;

$panel->display_on = false;             // blank; RAM keeps the picture
$panel->display_on = true;
$panel->sleep_mode_on = true;           // low power
$panel->sleep_mode_on = false;          // waits 120 ms
$panel->invert_display = false;
$panel->color_mode = ST77xxColorMode::COLOR18;
```

That covers `display_on`, `sleep_mode_on`, `invert_display`, `orientation`, `mad_ctrl`, `color_mode`, both gamma curves and each chip's own registers. The setter methods behind them, such as `setDisplay()` and `setPixelFormat()` (which also takes 12, 16 or 18), are public too.

Everything inside `batch()` goes out as one transaction:

```php
$panel->transport()->batch(function () use ($panel) {
    $panel->invert_display = true;
    $panel->orientation = ST77xxOrientation::ROTATED_180;
});
```

## Errors

Everything throws `ST77xxException`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.

Every transaction is checked. A part the bus refuses throws `writeFailed`, naming it. SPI has no acknowledge, so a missing panel can't be detected from the bus.

| Factory | When |
|---|---|
| `notConnected` | the protocol driver handed back no bus or pin |
| `invalidSpiMode` | `mode` isn't 0 to 3 |
| `invalidSpiClock` | `speed` below 1 Hz |
| `wrongSpiMode` | the bus is already open in a different mode than configured |
| `incompletePin` | a `dc` or `rst` config is missing `driver`, `device` or `pin` |
| `writeFailed` | the bus did not take a part of what was sent |
| `busCannotSend` | the bus cannot perform it at all, such as a send from memory; nothing was sent |
| `windowOutsidePanel`, `windowNotWholeUnits`, `wrongByteCount` | a window is off the panel or ends inside a byte, or its bytes don't fill it |
| `invalidPacketSize` | `max_packet_size` below 1 |
| `invalidColorMode` | a color depth the chip doesn't take |
| `invalidProperty` | an unknown property, configuration key or `panel` key |

A number outside its register's range throws, naming the setting and the range.

## Closing

```php
$panel->close();
```

`close()` releases the DC and RST pins. The SPI connection belongs to the protocol driver and stays open for other chips. The panel keeps showing its last frame; set `display_on = false` first to blank it.

## Configuration files

`config/circuits/st7735.php`, `st7789.php` and `st7796.php` share this shape:

| Key | Default | Meaning |
|---|---|---|
| `default_config` | `'spi'` | which entry under `configs` `conjure()` uses |
| `configs.<name>.protocol` | the entry's name | `spi`, so an app can keep `left` and `right` panels |
| `configs.spi.driver` | `'none'` | SPI adapter: `native` or `ftdi` |
| `configs.spi.device` | `''` | SPI bus number, or `ft232h` |
| `configs.spi.chip_select` | `0` | chip select |
| `configs.spi.mode` | `0` | SPI mode |
| `configs.spi.speed` | `10_000_000` | this chip select's clock in Hz |
| `configs.spi.dc` / `rst` | pins 0 / 1 | `driver`, `device`, `pin` for each line |
| `configs.*.panel` | the chip's size | the configuration class's arguments by name |
| `configs.*.boot_now` | `true` | boot during `conjure()` |

## Upgrading from 0.11.0

| 0.11.0 | 0.12 |
|---|---|
| `formatSpec()`, the `venusian-surface/*` requirements | `layout()`, which returns a `PanelLayout` |
| config keys `width`, `height`, `x_offset`, `y_offset`, `invert_display` | the same keys inside `panel` |
| config key `mad_ctrl` with named flags | `orientation` and `bgr` inside `panel` |
| `ST7735MADControl`, `ST7789MADControl`, `ST7796MADControl` | `ST77xxMADControl`, which holds an `ST77xxOrientation` |
| one `ColorMode` enum per chip | `ST77xxColorMode`; the ST7796 refuses `COLOR12`, which its datasheet doesn't list for SPI |
| `nfc`, `ifc`, `pfc` | `frame_rate`, `idle_frame_rate`, `partial_frame_rate` |
| ST7735 `power_control_1` / `_2` / `_3` / `_4` / `_5` | `analog_supply`, `gate_supply`, `amplifiers`, `idle_amplifiers`, `partial_amplifiers` |
| `porch_ctrl`, `gate_ctrl`, `lcm_ctrl`, `frame_rate_ctrl`, ST7789 `power_control_1` | `porches`, `gate_voltages`, `lcm_control`, `frame_rate`, `analog_supply` |
| `vdv_vrh_enable`, `vrh`, `vdv` | `gamma_voltage` |
| `inversion_ctrl`, `display_fn_ctrl`, `output_adjust`, ST7796 `power_control_2` / `_3` | `inversion_control`, `display_function`, `output_timing`, `gamma_voltage`, `driver_currents` |
| `v_com_ctrl` | `v_com` |
| `transmit()` sent a list of any length | the list must fill its window |
| `$panel->width` and other fixed keys as properties | `width()`, `height()`, `config()->get()` |
| driver `usb` | driver `ftdi` |

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against recording fake buses and pins, so it needs no hardware.

## Security

The driver writes commands and pixel data to hardware the PHP process can open. See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
