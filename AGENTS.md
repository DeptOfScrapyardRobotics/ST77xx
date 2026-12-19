# Agent guidelines — dept-of-scrapyard-robotics/st77xx

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport and adapter semantics belong to `scrapyard-io/framework`'s bundle; point there, do not restate them here.

## Where this package sits

`ext-chardev`, `ext-gpiod` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, the circuit catalog, `DisplayPanel`) → **`dept-of-scrapyard-robotics/st77xx`** (panel drivers) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/st77xx` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Displays\ST77xx\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework`, `venusian/framework` or any graphics package. Protocol components and adapters are `suggest`; requires follow imports.
- **One panel, three chips.** `ST77xxPanel` and `Concerns\ST77xxAPI` hold everything the chips share. A chip class holds only its RAM size, COLMOD byte, own registers and `_boot()`. A behavior two chips share moves up.
- **Panel = `Bootable` + `PipeablePanel` + `StatesLayout` + `Switchable` + `TransmitsFromMemory`.** Not `RefreshesOnCommand`: TFTs show on write. `layout()` follows `color_mode`.
- **Everything is a transaction.** The transport records into a `Transaction` and runs it with `TransactionRunner`; a conversation of several commands goes in `batch()`. Never call the bus's own `write()`, never sleep in PHP: `pause()`. The package never copies memory and never names a bus kind or driver.
- **Every transaction is checked.** A refused part throws `writeFailed` naming it. Windows and byte counts are checked before anything is sent.
- **The factory is the config shape.** `ConjuresOverSPI::spi()` parameters are exactly a `circuits.<chip>.configs.*` entry's keys; `panel` = the configuration's ctor args by name through `fromArray()`. Bus first, DC and RST after. A shared bus in another mode is refused.
- **One name per setting.** `settings()` maps a configuration key to its setter; `__get` / `__set` use that map. A new setting gets its key, its setter and its row there.
- **Registers on three levels.** A register with more than one setting is a `readonly` breakout whose fields are named for what they do, never for bits; enums hold the field's own value and the breakout places it; a register read from bytes gives the same bytes back, and a test proves it. Registers that answer one question are one value (`ST7789GammaVoltage`). Orientation is an enum, with MADCTL still reachable.
- **Orientation moves geometry.** Width, height and offsets turn with it against `ramGeometry()`. Constructor arguments describe one orientation together and are never turned.
- **The ST7796's own registers go through `unlocked()`**; the chip ignores them otherwise.
- **Reach the framework through the container.** 0.12 has no protocol aliases or facades. The factory resolves `gpio.spi` / `gpio.digital` from `ControlPanel::getInstance()`; apps call `app('circuit')->conjure()`.
- **Config** merges under `circuits.st7735` / `st7789` / `st7796`; publish tag `st77xx-config` → `config/circuits/*.php`. Package defaults are `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException` → `GPIOLevelException`.
- Enums int-backed, FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # recording fake buses and pins; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, under NTS and ZTS PHP before every commit; CI runs it on Ubuntu and macOS, PHP 8.4 to 8.6, NTS and ZTS. Suites stay hardware-free: panels are for scratch smoke scripts, never committed and never in `tests/`. `.okf/runbooks/hardware-smoke.md` has the script's shape.

Hardware truth: a 240×240 ST7789 on the Seengreat hat on `pi0`, spidev0.0, DC GPIO25, RST GPIO27, backlight GPIO24. The Pi 5's ST7796 belongs to the kernel's MIPI-DBI SPI driver: never drive it. A picture is proven only when someone watched the panel show it.
