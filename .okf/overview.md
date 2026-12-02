---
type: Package
title: dept-of-scrapyard-robotics/st77xx
description: ST7735, ST7789 and ST7796 TFT drivers for scrapyard-io/framework 0.11 — identity, requires, shared class shape, errors.
resource: composer.json
tags: [st7735, st7789, st7796, tft, display, spi, package]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-02T03:36:38Z }
sources:
  - id: composer
    resource: composer.json
    title: Package manifest
  - id: st7789
    resource: src/ST7789/ST7789.php
    title: ST7789
  - id: transport
    resource: src/Transports/ST77xxDataTransport.php
    title: ST77xxDataTransport
  - id: exception
    resource: src/ST77xxException.php
    title: ST77xxException
  - id: fill
    resource: src/ST77xxFills.php
    title: ST77xxFills
---

# Identity

| Field | Value |
|---|---|
| Composer | `dept-of-scrapyard-robotics/st77xx` **0.11.0**, alias `dev-main` → `0.11.x-dev` |
| PHP | `^8.4\|^8.5\|^8.6` |
| Namespace | `DeptOfScrapyardRobotics\Displays\ST77xx\` → `src/` |
| Provider | `Providers\ST77xxServiceProvider` (`extra.venusian.providers`) |
| Catalog slugs | `st7735`, `st7789`, `st7796` |

# Requires

Split components only.[^composer]

| Package | Why |
|---|---|
| `gpio/contracts` ^0.11.1 | SPI + digital-out transport, `DisplayPanel` + children, `DataCommander`, `NutsAndBolts\WritesFromMemory`; exception root |
| `gpio/integrated-circuits` ^0.11.1 | `Bootable`, `DataRegister` |
| `gpio/nuts-and-bolts` ^0.11.1 | `byte2bits()` in breakouts |
| `venusian-surface/contracts` ^0.11.0 | `StatesFormat` + the format enums |
| `venusian-surface/nuts-and-bolts` ^0.11.0 | `FormatSpec` |
| `venusian-voyager/nuts-and-bolts` | `ServiceProvider` |
| `venusian-voyager/vessel` | `ControlPanel` — `spi()` resolves `gpio.spi` / `gpio.digital` |

Suggests: `gpio/spi`, `gpio/digital`, `microscrap/scrapyard-usb` (driver `usb`, ext-ftdi), `microscrap/scrapyard-linux` (driver `native`, ext-posi).

# Shape (same for each chip)

| Piece | ST7735 / ST7789 / ST7796 |
|---|---|
| panel | `ST77xx\{Chip}\{Chip}` — `Bootable` + `DisplayPanel` + `WindowAddressable` + `Switchable`; uses `ConjuresOverSPI`, `ST77xxOrientation`, `ST77xxFills`[^st7789] |
| settings | `{Chip}Configuration` — `get()` / `set()`, unknown key → `invalidProperty` |
| setters | `Concerns\{Chip}API` — write chip, then configuration |
| lifecycle | `Concerns\{Chip}Bootstrap` — `__get` (any config key), `__set` (keys with setters), `_boot()` |
| registers | `Breakouts\*`, `Enums\*` (incl. `{Chip}OpCode`, `{Chip}ColorMode`) |

Shared: `Transports\ST77xxSPITransport`, `ST77xxFills`, `ST77xxException`, `Providers\ST77xxServiceProvider`.

Build: `conjure('{chip}')` / `{Chip}::spi(...)` → booted panel. By hand: `new {Chip}(ST77xxDataTransport $transport, {Chip}Configuration $props, bool $boot_now = false)`. `close()` → transport releases DC + RST; bus slave stays with its driver.

`formatSpec()` answers Surface's `StatesFormat`; `generateFormatSpec()` / `setFormatSpec()` are plain methods.

Every SPI write checked: short or failed → `spiWriteFailed`.[^transport] SPI has no acknowledge: absent panel boots without error.

Color mode: 12 / 16 / 18-bit, switchable any time; FormatSpec + `fill()` follow.[^fill]

# Errors

`ST77xxException` → `CircuitException` → `GPIOLevelException`.[^exception]

| Factory | When |
|---|---|
| `notConnected` | protocol driver handed back no bus or pin |
| `invalidSpiMode` | `mode` not 0–3 |
| `invalidSpiClock` | `speed` < 1 |
| `wrongSpiMode` | bus already open in another mode than configured |
| `incompletePin` | `dc` / `rst` missing `driver`, `device` or `pin` |
| `spiWriteFailed` | bus wrote fewer bytes than asked |
| `invalidPacketSize` | `max_packet_size` < 1 |
| `invalidRegisterValue` | breakout field (gamma bytes included; ST7735 gamma 0–63) or fill channel out of range |
| `busCannotSendFromMemory` | `transmitFrom()` on a bus without `WritesFromMemory` |
| `wrongByteCount` | `transmitFrom()` span total other than `rowBytes(width) × height`; nothing sent |
| `windowNotWholePixels` | `transmitFrom()` width not a whole number of column units (odd at 12-bit); nothing sent |
| `invalidColorMode` | `setPixelFormat()` int not 12 / 16 / 18 |
| `invalidProperty` | unknown key, or write to key without setter |

# Related

* [controllers](/controllers.md) · [connecting](/connecting.md) · [drawing](/drawing.md) · [settings](/settings.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^composer]: Package manifest
[^st7789]: ST7789
[^transport]: ST77xxDataTransport
[^exception]: ST77xxException
[^fill]: ST77xxFills
