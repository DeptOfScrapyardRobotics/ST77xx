---
type: Package
title: dept-of-scrapyard-robotics/st77xx
description: ST7735, ST7789 and ST7796 TFT drivers for scrapyard-io/framework 0.12 — identity, requires, class shape, errors.
resource: composer.json
tags: [st7735, st7789, st7796, tft, display, spi, package]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-19T17:30:00Z }
sources:
  - id: composer
    resource: composer.json
    title: Package manifest
  - id: panel
    resource: src/ST77xxPanel.php
    title: ST77xxPanel
  - id: api
    resource: src/Concerns/ST77xxAPI.php
    title: ST77xxAPI
  - id: transport
    resource: src/Transports/ST77xxDataTransport.php
    title: ST77xxDataTransport
  - id: exception
    resource: src/ST77xxException.php
    title: ST77xxException
---

# Identity

| Field | Value |
|---|---|
| Composer | `dept-of-scrapyard-robotics/st77xx` **0.12.0**, alias `dev-main` → `0.12.x-dev` |
| PHP | `~8.4.27\|\|^8.5.12` |
| Namespace | `DeptOfScrapyardRobotics\Displays\ST77xx\` → `src/` |
| Provider | `Providers\ST77xxServiceProvider` (`extra.venusian.providers`) |
| Catalog slugs | `st7735`, `st7789`, `st7796` |

# Requires

Split components only, no graphics package.[^composer]

| Package | Why |
|---|---|
| `gpio/contracts` ^0.12.0 | transports, `Transaction`, `PanelLayout`, the panel contracts; exception root |
| `gpio/integrated-circuits` ^0.12.0 | `Bootable`, `DataRegister` |
| `gpio/nuts-and-bolts` ^0.12.0 | `TransactionRunner` |
| `venusian-voyager/nuts-and-bolts` | `ServiceProvider` |
| `venusian-voyager/vessel` | `ControlPanel`: `spi()` resolves `gpio.spi` / `gpio.digital` |

Suggests: `gpio/spi`, `gpio/digital`, `microscrap/scrapyard-linux` (driver `native`), `microscrap/scrapyard-ftdi` (driver `ftdi`).

# Shape

| Piece | What it holds |
|---|---|
| `ST77xxPanel` | windows, pixels, `layout()`, memory, piping, `close()`[^panel] |
| `Concerns\ST77xxAPI` | the commands the chips share, properties, orientation geometry[^api] |
| `Concerns\ConjuresOverSPI` | the `spi()` factory |
| `ST77xxConfiguration` | geometry and shared settings; `fromArray()`, `get()`, `set()` |
| `{Chip}\{Chip}` | `ramGeometry()`, `pixelFormatByte()`, `settings()`, its own setters, `_boot()` |
| `{Chip}\{Chip}Configuration` | defaults and the chip's registers |
| `Breakouts\`, `{Chip}\Breakouts\` | shared: `ST77xxMADControl`, `ST77xxGamma`; the rest per chip |

Build: `conjure('{chip}')` / `{Chip}::spi(...)` → booted panel. By hand: `new {Chip}(ST77xxDataTransport, {Chip}Configuration, bool $boot_now = false)`. `close()` releases DC and RST; the bus stays with its driver.

Everything sent is a `Transaction`, run by `TransactionRunner`; `transport()->batch()` joins several sends into one.[^transport] A boot is one transaction. SPI has no acknowledge: an absent panel boots without error.

# Errors

`ST77xxException` → `CircuitException` → `GPIOLevelException`.[^exception]

| Factory | When |
|---|---|
| `notConnected`, `incompletePin` | no bus or pin; a pin config missing a key |
| `invalidSpiMode`, `invalidSpiClock`, `wrongSpiMode` | refused before the bus is touched, or a shared bus in another mode |
| `writeFailed` | the bus refused a part; names it |
| `busCannotSend` | the bus cannot perform it, such as a send from memory; nothing sent |
| `windowOutsidePanel`, `windowNotWholeUnits`, `wrongByteCount` | window or bytes do not fit; nothing sent |
| `invalidPacketSize`, `invalidColorMode`, `invalidProperty` | as named |
| `ensureBetween`, `notInSteps`, `wrongParameterCount` | a register value its field has no room for |

# Related

* [controllers](/controllers.md) · [connecting](/connecting.md) · [drawing](/drawing.md) · [settings](/settings.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^composer]: Package manifest
[^panel]: ST77xxPanel
[^api]: ST77xxAPI
[^transport]: ST77xxDataTransport
[^exception]: ST77xxException
