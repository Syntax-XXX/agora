# Registry

A registry is a static website that lists packages and serves them as zip files. The official registry is the
[moothold-extensions](https://github.com/Syntax-XXX/moothold-extensions) repository, published on GitHub Pages:

| File | URL |
|---|---|
| Catalog (HTML) | <https://syntax-xxx.github.io/moothold-extensions/> |
| Index | <https://syntax-xxx.github.io/moothold-extensions/index.json> |
| Signature | <https://syntax-xxx.github.io/moothold-extensions/index.json.sig> |
| Public key | <https://syntax-xxx.github.io/moothold-extensions/registry.pub> |

Any static host works: GitHub Pages, GitLab Pages, an nginx directory, an S3 bucket.

## `index.json`

```json
{
  "generated": "2026-12-06T15:10:00+00:00",
  "base_url": "https://syntax-xxx.github.io/moothold-extensions",
  "packages": [
    {
      "id": "moothold/auth-oidc",
      "type": "extension",
      "version": "1.0.0",
      "name": { "en": "OIDC Authentication", "de": "OIDC-Authentifizierung" },
      "description": "",
      "requires": { "moothold": "^1.0", "php": ">=8.1" },
      "dependencies": [],
      "category": "security",
      "icon": "key",
      "license": "MIT",
      "size": 6886,
      "sha256": "c5524e26…",
      "download_url": "https://syntax-xxx.github.io/moothold-extensions/packages/moothold/auth-oidc/auth-oidc-1.0.0.zip"
    }
  ],
  "flavors": [ … ]
}
```

## Trust chain

1. `index.json.sig` is an RSA-SHA256 signature (raw bytes) of `index.json`, made with the registry's private key.
2. A forum verifies it with the registry's public key (`--registry-key`). Without a valid signature it installs
   nothing.
3. Each package's `sha256` is part of the signed index. After downloading a zip, the forum compares its hash and
   refuses a mismatch.

An attacker who can change files on the web host, or intercept the download, still cannot make a forum install a
modified package: they would need the private key.

Verify the official index by hand:

```bash
curl -sO https://syntax-xxx.github.io/moothold-extensions/index.json \
     -sO https://syntax-xxx.github.io/moothold-extensions/index.json.sig \
     -sO https://syntax-xxx.github.io/moothold-extensions/registry.pub
openssl dgst -sha256 -verify registry.pub -signature index.json.sig index.json
```

## Run your own registry

```bash
git clone https://github.com/Syntax-XXX/moothold-extensions.git my-registry
cd my-registry
php tools/keygen.php --output-dir keys      # keys/registry.key (keep secret!) and keys/registry.pub
# put your packages under extensions/<vendor>/<name>/
php tools/build.php --all --base-url https://example.org/registry --output dist
php tools/sign.php dist/index.json --key-file keys/registry.key
cp keys/registry.pub dist/
# upload dist/ to https://example.org/registry/
```

Forums then use `--registry https://example.org/registry/index.json --registry-key registry.pub`.

!!! danger "Protect the private key"
    Never commit `registry.key` and never put it in CI. Whoever holds it can make every forum that trusts your
    registry install their code. Keep an offline backup: if the key is lost, every forum has to be told to trust a
    new public key.

The official registry is published with `tools/publish.sh`. It builds from the committed state only, checks every
hash and the signature, renders the catalog and pushes the result to the `gh-pages` branch.
