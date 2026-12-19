---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/st77xx

ST7735, ST7789 and ST7796 color TFT drivers for `scrapyard-io/framework` 0.12. SPI + DC/RST, conjured from config, boot and windows as single transactions, registers as named breakouts, `layout()` per color mode, sends from memory, orientation that carries size and offsets.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - ST7735, ST7789 and ST7796 TFT drivers for scrapyard-io/framework 0.12 — identity, requires, class shape, errors.
* [Connecting](connecting.md) - conjure() and the spi() factory, SPI mode and clock, sharing a bus, DC and RST, building the transport by hand.
* [Controllers](controllers.md) - Boot sequence as sent, defaults and register breakouts per chip.
* [Drawing](drawing.md) - layout() and packing, transmit() windows, sends from memory, piping, fill(), live timings.
* [Settings](settings.md) - Properties and setters, MADCTL, orientation with size and offsets following.
* [Wiring config](wiring-config.md) - circuits.st7735 / st7789 / st7796 keys, how conjure() reads them, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite from Packagist on PHP 8.4 to 8.6, NTS and ZTS, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the pi0's ST7789 hat, scratch script booted through the real provider.

# Log

* [log.md](log.md)
