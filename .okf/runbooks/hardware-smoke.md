---
type: Runbook
title: Hardware smoke
description: Proving a change on the two benches — Pi 5 ST7796 on spidev, FT232H ST7789 over MPSSE SPI — with a scratch script booted through the real providers.
tags: [hardware, smoke, raspberry-pi, ft232h, spi]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-02T03:46:33Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresOverSPI.php
    title: ConjuresOverSPI
  - id: orientation
    resource: src/Concerns/ST77xxOrientation.php
    title: ST77xxOrientation
---

# Rule

Pest suite stays hardware-free. Panels are proven by scratch scripts outside the repo, never committed. Someone watches the panel: a run with no eyes on it proves only that the bus took the bytes.

# Benches

| Bench | Panel | Bus | DC | RST |
|---|---|---|---|---|
| Raspberry Pi 5 (`fnk`), driver `native` | ST7796 480×320 | spidev0.0 (`device` 0, `chip_select` 0) | GPIO22 (device 0) | GPIO24 (device 0) |
| Mac + FT232H (0403:6014), driver `usb` | ST7789 240×320 | `ft232h`, `chip_select` 0 = D4 | pin 1 = D5 | pin 2 = D6 |

# Scratch project

Composer project outside the repo: this package by path repo, with `gpio/*` and `venusian-surface/{contracts,nuts-and-bolts}` from path repos as the [testing](/runbooks/testing.md) workbench has them, the adapter, `gpio/digital`, `gpio/spi`, `gpio/i2c`, `venusian-voyager/io-pools`, `venusian-voyager/config`. Extension 0.10 not installed system-wide → build it in scratch, run `php -n -d extension=<scratch>/modules/<ext>.so`.

Boot like an app: stub `FrameworkCore` container with `config`, `registerInstance(Loop::class, $loop)`, then `register()` + `boot()` of `I2CServiceProvider`, `SPIServiceProvider`, `DigitalIOServiceProvider`, `UARTServiceProvider`, `PWMServiceProvider`, `IntegratedCircuitsServiceProvider`, the adapter's provider, `ST77xxServiceProvider`. Define `config()` over the container's repository. Then `app('circuit')->conjure('st7796' | 'st7789')`.

Pi copy: `COPYFILE_DISABLE=1 tar --no-mac-metadata --no-xattrs --exclude vendor -czf - … | fnk 'tar -xzf - -C ~/st-smoke'`; remove `~/st-smoke` after. Announce each run with `say` before the panel lights.

# Checks

Pause a few seconds per step so the watcher can confirm each.

1. `conjure()` → `hasBooted()`, size, spec depth, boot time.
2. `fill()` red, green, blue, white: colors right (BGR bit and inversion).
3. A pattern packed by the script per `formatSpec()` → `transmit()`: white border, R/G/B/W bars, gray ramp, yellow square top-left.
4. 64×64 magenta region at the center: rest unchanged.
5. The same from memory: a frame packed into `posi_mem_alloc()` memory by the script (ext-posi), `transmitFrom(0, 0, [[$address, w × h × 2]])`, then a 64×64 block from a second buffer with origin and size: same picture, rest unchanged. Needs the `native` SPI transport (`WritesFromMemory`). Pass no `speed` to run at the package's default 10 MHz.
6. Quarter turn: new `{Chip}MADControl` with MV and MX toggled; `width()` / `height()` swap; redraw: yellow square in the new top-left. Turn back, redraw.
7. 10 full frames timed; `invert_display` toggle; `display_on` off / on (picture kept); black fill; `close()`.

Expected numbers: [drawing live reference](/drawing.md#live-reference).

# Related

* [drawing](/drawing.md) · [connecting](/connecting.md) · [settings](/settings.md)
