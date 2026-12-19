---
type: Guide
title: Connecting an ST77xx panel
description: conjure() and the spi() factory, SPI mode and clock, sharing a bus, DC and RST, building the transport by hand.
tags: [spi, transport, dc, rst, conjure, ft232h, spidev]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T06:30:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresOverSPI.php
    title: ConjuresOverSPI
  - id: transport
    resource: src/Transports/ST77xxSPITransport.php
    title: ST77xxSPITransport
  - id: conjure-tests
    resource: tests/Factories/ConjureTest.php
    title: conjure tests
---

# conjure

`app('circuit')->conjure('st7789')` → `circuits.st7789` → named config (or `default_config`) → `ST7789::spi()` with config keys as named args → booted panel. Same for `st7735`, `st7796`. Keys: [wiring-config](/wiring-config.md).

# spi()

`{Chip}::spi(string $driver, string|int $device, array $dc, array $rst, int $chip_select = 0, int $mode = 0, int $speed = 10_000_000, array $panel = [], bool $boot_now = true)`[^factory]

- `mode` not 0–3, `speed` < 1 or an unknown `panel` key → refused before the bus is touched.
- Bus not connected → opened in `mode` at `speed`. Already open → shared; another mode refused.
- `$spi->speed($speed)` on this chip select whatever the bus clock.
- `dc`, `rst` = `{driver, device, pin}` outputs from `gpio.digital`, opened after the bus, so FT232H pins ride the SPI engine's context.[^conjure-tests]
- `panel` = the configuration's constructor arguments by name.

# Transport

`new ST77xxSPITransport(SPITransport $transport, DigitalOutTransport $dc, DigitalOutTransport $rst, int $max_packet_size = 2048)`[^transport]

- `command(reg, params)`: DC low → `[reg]` → DC high → params.
- `data(array|string)`, `dataFrom(spans)`: DC high, packets ≤ `max_packet_size`; spans cut by address.
- `reset()`: RST high 10 ms → low 10 ms → high 120 ms. The datasheets want 120 ms between a reset and `11`.
- `pause(us)`: a wait inside the transaction. `close()`: DC + RST `close()`.

FT232H `chip_select` and pins 0–3 = D4–D7, 4–11 = C0–C7.

# By hand

```php
$spi = app('gpio.spi')->driver('native')->connectTo(0)->mode(0)->speed(10_000_000)->register()->device(0, 0);
$pins = app('gpio.digital')->driver('native')->connectTo(0)->register();
$panel = new ST7796(new ST77xxSPITransport($spi, $pins->output(0, 22), $pins->output(0, 24)), new ST7796Configuration, boot_now: true);
```

# Related

* [wiring-config](/wiring-config.md) · [overview](/overview.md)

[^factory]: ConjuresOverSPI
[^transport]: ST77xxSPITransport
[^conjure-tests]: conjure tests
