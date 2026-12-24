# TODO

- 2026-12-24: Handle a missing maximum in `StringLengthValidator` and `CountValidator`. The core defaults to `PHP_INT_MAX`, which ends up in the error message. Found while testing v13 support.
- 2026-12-24: Support the form framework's `templateVariant: version2`. The field partial always renders `version1` markup. Found while testing v13 support.
