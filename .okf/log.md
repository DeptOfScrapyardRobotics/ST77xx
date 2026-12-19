# dept-of-scrapyard-robotics/st77xx Update Log

## 2026-12-19
* **Version**: 0.12.0 with the scrapyard-io 0.12 ecosystem: `version` 0.12.0, `dev-main` → `0.12.x-dev`; `gpio/*`, `venusian-voyager/*` and the `microscrap/*` suggestions `^0.12.0`; PHP `~8.4.27||^8.5.12`, the framework's floor; Pest v5, since Pest 4 does not install on PHP 8.6. The rebuild logged below as 0.11.5 was never tagged: 0.12.0 is its first release. CI is new: Ubuntu 24.04 and macOS 15, PHP 8.4, 8.5 and 8.6, NTS and ZTS. [testing](/runbooks/testing.md): the suite installs from Packagist, with no path repository. No API change.
* **Verified**: 124 passed on PHP 8.4, 8.5 and 8.6, each NTS and ZTS, on macOS, and on Ubuntu 24.04 with PHP 8.4 NTS, 8.4 ZTS and 8.5 ZTS, on `gpio/*` 0.12.1, `venusian-voyager/*` 0.12.0 and Pest 5.4.0 from Packagist. No bench was run on 0.12.
* **Update**: `dept-of-scrapyard-robotics/gc9a01` no longer extends `ST77xxPanel` or requires this package: a chip package stands alone. Nothing here changed; no other package builds on this one.

## 2026-12-15
* **Addition**: [drawing](/drawing.md), README — `kernelFirmware()` writes the start-up file Linux's `panel-mipi-dbi` loads. `ST77xxDataTransport` subclasses implement `perform()` in place of `bus()`. Its file drives the `pi0` hat as `SPI-1`. Pinned by `tests/KernelFirmwareTest.php`.
* **Update**: exception messages say "the panel", since `dept-of-scrapyard-robotics/gc9a01` extends `ST77xxPanel` and throws them too.
* **Update**: 0.11.5 on `gpio/*` ^0.11.5, no graphics package. [overview](/overview.md): one `ST77xxPanel` under the three chips. [drawing](/drawing.md): `layout()` replaces `formatSpec()`; a window and its bytes are one transaction; `transmit()` counts its bytes too. [settings](/settings.md): `orientation`, one `ST77xxMADControl`. [controllers](/controllers.md): registers as named breakouts, one gamma voltage over three commands; the ST7796 has no 12-bit mode. [wiring-config](/wiring-config.md): `panel`.
* **Correction**: the ST7796's own setters unlock its registers; outside a boot the chip ignored them. `reset()` waits 120 ms before anything else is sent, as the ST7735S and ST7789 datasheets ask.
* **Verified**: 111 passed on PHP 8.4 NTS, 8.4 ZTS and 8.5. Both adapters' real buses took every send. The ST7789 picture was photographed on the `pi0` hat: colors, edges and handedness right ([drawing](/drawing.md)).
* **Correction**: a turn mirrored the wrong RAM axis when the old or new orientation exchanges axes: a 240×240 ST7789 in `ROTATED_90` showed its picture 80 pixels off. [settings](/settings.md): MX mirrors RAM columns, MY RAM rows. Photographed wrong and watched right on the `pi0` hat; 119 passed on PHP 8.4 NTS, 8.4 ZTS and 8.5.
* **Rule**: [hardware smoke](/runbooks/hardware-smoke.md): the Pi 5's ST7796 belongs to the kernel's MIPI-DBI SPI driver and is not a bench.

## 2026-12-02
* **Update**: [drawing](/drawing.md) live reference — the Pi ST7796 `transmitFrom()` picture was watched on 2026-12-01: the eight bars and the bordered 64×64 block shown as sent, colors, order and place right; the row no longer says the picture is unwatched.
* **Update**: [drawing](/drawing.md) live reference — Pi 5 ST7796 `transmitFrom()` over spidev0.0 at the 10 MHz default, DC GPIO22, RST GPIO24: boot 166 ms, whole frame 250 ms (307 200 B), 64×64 region 7 ms; the bus took every write, the picture is not yet watched. The framebuffer-packing timing line, which named a gone package, is removed. [hardware smoke](/runbooks/hardware-smoke.md): a from-memory step.
* **Update**: [drawing](/drawing.md), [overview](/overview.md), README, AGENTS — ST7735, ST7789 and ST7796 implement `TransmitsFromMemory` through one trait, `ST77xxMemoryWrites`: window, `2C`, then `ST77xxDataTransport::dataFrom()` (packets cut by address; SPI: DC high, one `writeFrom()` each, checked). Refused before any command: an odd 12-bit width (`windowNotWholePixels()`), a span total other than `rowBytes(width) × height` (`wrongByteCount()`); a bus without `WritesFromMemory` → `busCannotSendFromMemory()`. `transmit()`, `openWindow()`, `pixelBus()` unchanged. The `@var` in ST7735's and ST7796's `generateFormatSpec()` names their own color mode enum. Pinned by `tests/TransmitFromMemoryTest.php`; 142 passed on Homebrew PHP 8.4 NTS and ZTS.
* **Update**: 0.11 line. [overview](/overview.md): `version` 0.11.0, `dev-main` → `0.11.x-dev`; `gpio/*` ^0.11.1 (require, require-dev, suggest), `venusian-surface/contracts` and the new `venusian-surface/nuts-and-bolts` ^0.11.0, voyager ^0.11.0. FormatSpec and its enums from `Surface\NutsAndBolts` / `Surface\Contracts\NutsAndBolts`; `WritesFromMemory` from `GeneralPurposeIO\Contracts\NutsAndBolts`. ST7735, ST7789 and ST7796 implement `StatesFormat`. No behavior change.
* **Pending**: `StatesFormat` lands in the topside release after 0.11.5, and that number is Angel's; the `venusian-surface/contracts` and `venusian-surface/nuts-and-bolts` lines must name it when he tags.
* **Update**: README, [drawing](/drawing.md), [hardware smoke](/runbooks/hardware-smoke.md) — examples and sources no longer name the rejected surface package or a caller. `ConfigPathVessel` implements voyager 0.11's `FrameworkCore`.
* **Creation**: [testing](/runbooks/testing.md) runbook: the workbench. 103 passed on Homebrew PHP 8.4 NTS and ZTS.

## 2026-10-04
* **Update**: [drawing](/drawing.md) piping: ST7735 / ST7789 / ST7796 implement `PipeablePanel` (`openWindow()`, `pixelBus()`) through `ST77xxPipes`; `ST77xxDataTransport` gains `beginData()` and `memoryBus()`. Pinned by `tests/PipeTest.php`.
* **Update**: 0.10 port. [overview](/overview.md): requires 0.10 split components plus `venusian-surface/contracts` and `venusian-voyager/vessel`; no `FormatSpecification` in Surface 0.10; every SPI write checked; new exceptions.
* **Update**: [connecting](/connecting.md) rewritten for `conjure()` and `spi()`: container managers, 10 MHz default clock per chip select, configured mode refused on a bus in another, offsets and inversion from config, both benches. [wiring-config](/wiring-config.md): `speed`, `x_offset`, `y_offset`, `invert_display`, `protocol`, `boot_now`.
* **Update**: [settings](/settings.md): a `mad_ctrl` write moves width, height and offsets to the new orientation. [drawing](/drawing.md): packing through a Surface framebuffer; live reference from both benches. [controllers](/controllers.md): orientation note.
* **Update**: [overview](/overview.md) errors: gamma tables and ST7796 output adjust refuse out-of-range bytes (ST7735 gamma 0–63, others 0–255) instead of masking them.
* **Removal**: the three 0.8 warning notes (MPSSE clock, MADCTL size, unchecked writes): the 0.10 FT232H adapter honors `speed()` and the factory sets it, MADCTL writes carry size and offsets, writes throw on failure.
* **Creation**: [hardware smoke](/runbooks/hardware-smoke.md) runbook.

## 2026-09-18
* **Update**: [overview](/overview.md) — `ST7735` / `ST7789` / `ST7796` also implement `WindowAddressable` and `Switchable`, the new `DisplayPanel` children in gpio/contracts; `DisplayPanel` itself now carries `transmit()` and extends `FormatSpecification`. Pinned by `tests/ContractsTest.php`; suite 59 passed.

## 2026-09-16
* **Update**: [drawing](/drawing.md), [overview](/overview.md) — `fillRgb565()` replaced by mode-neutral `fill(r, g, b)` packed from the current FormatSpec; color mode switching documented.
* **Removal**: traps/fill-is-rgb565 (fill no longer depth-bound); unused `ST77xxCatalogIc`, `ST77xxConsoleCommand`, `ST77xxSmokeColor` enums.
* **Creation**: bundle seeded for 0.8.0 — [overview](/overview.md), [connecting](/connecting.md), [controllers](/controllers.md), [drawing](/drawing.md), [settings](/settings.md), [wiring-config](/wiring-config.md), four [traps](/traps/index.md).
