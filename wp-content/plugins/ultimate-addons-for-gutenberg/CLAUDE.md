# Spectra Legacy (UAGB) — CLAUDE.md

## Project Overview

**Spectra Legacy** (`ultimate-addons-for-gutenberg`) is the original BSF Gutenberg block plugin providing 51 blocks under the `uagb/` namespace.

- **Plugin slug:** `ultimate-addons-for-gutenberg`
- **Text domain:** `ultimate-addons-for-gutenberg`
- **PHP class prefix:** `UAGB_` (no namespace — global scope)
- **Block namespace:** `uagb/`
- **Constants prefix:** `UAGB_`
- **Version:** 2.20.2
- **Minimum PHP:** 5.6 | **Minimum WP:** 4.7

**This is the v2 / legacy product line.** The V3 successor is `spectra-blocks` + `spectra-blocks-pro`.

## Tech Stack

| Layer | Technology |
|-------|-----------|
| PHP Backend | WordPress plugin API, global `UAGB_*` classes (no namespace) |
| JS Frontend | React, Gutenberg Block Editor API, ES6+ |
| CSS | SCSS, inline styles per block |
| Build | Webpack (custom config) |
| Admin | React SPA (`admin-core/`) |
| Testing | PHPUnit, Playwright |

## Directory Structure

```
ultimate-addons-for-gutenberg.php   # Entry point, constants, PHP version check
classes/
  class-uagb-loader.php             # Main singleton — bootstraps everything
  class-uagb-init-blocks.php        # Registers all 51 blocks
  class-uagb-block-helper.php       # Shared block utilities (~122KB — large, avoid adding to)
  class-uagb-post-assets.php        # Per-post CSS/JS generation (inline styles)
  class-uagb-admin.php              # Admin hooks
  class-uagb-rest-api.php           # Custom REST endpoints
  analytics/                        # Block usage event tracking
  migration/                        # Data migration scripts
src/
  blocks/                           # 51 block editor JS implementations
  blocks/extensions/                # Cross-cutting editor enhancements
  components/                       # Shared React controls
  store/                            # Block editor Redux store
includes/
  blocks/                           # PHP render callbacks per block
admin-core/                         # Standalone React admin SPA
lib/                                # Shared BSF libraries
blocks-config/                      # Block control schemas and icon database
assets/                             # Static assets (images, icons)
dist/                               # Compiled output
```

## Development Commands

```bash
# JS build
npm run build              # Production build
npm run start              # Dev watch

# PHP
composer run phpcs         # PHPCS linting
./vendor/bin/phpunit       # PHPUnit tests
./vendor/bin/phpstan       # PHPStan static analysis

# Admin dashboard (from admin-core/)
cd admin-core && npm run build
```

## Key Conventions

### PHP
- No namespace — all classes are `UAGB_{Name}` in global scope
- Singleton pattern: `static $instance`, `get_instance()`, private `__construct()`
- Block styles are generated as inline `<style>` tags via `class-uagb-post-assets.php` — not static CSS files
- `class-uagb-block-helper.php` provides shared methods used by almost all blocks — minimize adding to it
- Follow WPCS: tabs, Yoda conditions, spaces inside parentheses
- `@since` tags use `x.x.x` placeholder

### JavaScript
- Import block attributes from `attributes.js` pattern (per block)
- `styling.js` computes inline CSS object from block attributes (mirrors PHP)
- Shared controls in `src/components/` — prefer reusing over duplicating
- `src/store/` — custom Redux store for editor state

### Naming Reference

| Item | Convention | Example |
|------|-----------|---------|
| Block name | `uagb/{name}` | `uagb/advanced-heading` |
| PHP class | `UAGB_{Name}` | `UAGB_Advanced_Heading` |
| Constants | `UAGB_*` | `UAGB_VER` |
| Text domain | `ultimate-addons-for-gutenberg` | — |
| AJAX actions | `uagb_{name}` | `uagb_save_settings` |
| Option keys | `uagb_{name}` | `uagb_blocks` |
| Script handles | `uagb-{name}` | `uagb-common-js` |

## Block Inline Styles Pattern

Each block computes styles in two places (kept in sync):
1. **`styling.js`** — generates a CSS object used for editor preview
2. **`class-uagb-post-assets.php`** — PHP generates equivalent inline `<style>` for frontend

When changing block styling attributes, update both places.

## Shared Libraries (`lib/`)

Managed via Composer with private BSF VCS repos. Never modify files inside `lib/` directly — update via `composer update`.

| Library | Purpose |
|---------|---------|
| `zip-ai` | Zip AI assistant |
| `one-onboarding` | User onboarding |
| `bsf-analytics` | Analytics opt-in |
| `astra-notices` | Admin notices |

## Gotchas

- **Node version:** UAGB builds require Node 14.17.3 — use `nvm use 14.17.3`
- **`class-uagb-block-helper.php`** is 122KB — treat it as append-only; refactoring it risks regressions across all 51 blocks
- **Inline styles, not static CSS** — block styles are generated on-the-fly per page; no static CSS enqueue for block-specific styles
- **`spectra-pro`** is the premium companion — it requires `SPECTRA_CORE_REQUIRED_VER` to match

## Architecture Reference

See [`ARCHITECTURE.md`](ARCHITECTURE.md) for system diagrams and data flow.
