# Agora Extensions

Official extensions for Agora Forum. These extend core functionality with plugins.

## Extension Registry

Extensions are stored in `../agora-extensions` and signed for integrity.

## Installation

```bash
# List available extensions
php extensions list

# Install an extension
php extensions install <name>

# Update installed extensions
php extensions update

# Remove an extension
php extensions remove <name>
```

## Available Extensions

- **captcha** — Google reCAPTCHA v3 integration
- **akismet** — Spam detection via Akismet API
- **rich-editor** — WYSIWYG editor (TinyMCE)
- **analytics** — Page view tracking and statistics
- **sitemap** — XML sitemap generation

## Extension Structure

```
extensions/
├── <name>/
│   ├── extension.json    # Extension metadata & manifest
│   ├── src/              # Extension source code
│   └── assets/           # JS/CSS assets
```

## Extension Manifest (extension.json)

```json
{
  "name": "example",
  "version": "1.0.0",
  "description": "Example extension",
  "author": "Your Name",
  "license": "MIT",
  "requires": {
    "agora": ">=1.0.0"
  },
  "hooks": ["before_request", "after_post"]
}
```

## Security

All official extensions are cryptographically signed. The extension manager verifies signatures before installation.
