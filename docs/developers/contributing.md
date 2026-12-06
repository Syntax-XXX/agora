# Contributing

Moothold is in early beta, and bug reports are the most useful contribution right now. Open an
[issue](https://github.com/Syntax-XXX/moothold/issues) with the steps to reproduce, what you expected, what happened,
and your PHP version.

## Run the forum from source

```bash
git clone https://github.com/Syntax-XXX/moothold.git
cd moothold
mkdir -p storage
echo 'dev-password' | php bin/moothold install --name "Dev" --admin-user admin --admin-email admin@example.org \
    --admin-password-stdin --flavor bare
php -S 127.0.0.1:8088 -t public public/serve.php
```

## Run the tests

The acceptance tests need Python 3 and PHP. Each test starts its own forum on a free port and removes it afterwards.

```bash
python3 tests/acceptance/acceptance.py            # installation, core pages, security basics
python3 tests/acceptance/acceptance_forum.py      # accounts, threads, replies, search, admin
python3 tests/acceptance/acceptance_platform.py   # registry signing, flavors, tamper checks, OIDC
```

`acceptance_platform.py` expects the [moothold-extensions](https://github.com/Syntax-XXX/moothold-extensions) repository
next to this one (`../moothold-extensions`) or at the path in `MOOTHOLD_EXTENSIONS`. All three must pass before a change
is merged.

## Work on the docs

The documentation is in `docs/` and built with [MkDocs](https://www.mkdocs.org) and the Material theme:

```bash
python3 -m venv .venv && .venv/bin/pip install mkdocs-material
.venv/bin/mkdocs serve        # http://127.0.0.1:8000, reloads on save
```

Pushing to `master` publishes the docs to GitHub Pages.

## Design

The look of Moothold is defined in [`DESIGN.md`](https://github.com/Syntax-XXX/moothold/blob/master/DESIGN.md). Read it
before changing pages or writing a theme.
