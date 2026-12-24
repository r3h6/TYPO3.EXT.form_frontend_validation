# TODO

- 2026-12-24: Fix `DateRangeValidator` limits. They are rendered in the display format (`30.11.2024`), but date inputs submit `Y-m-d`, so Parsley rejects every date, valid ones included. Found while testing v13 support.
- 2026-12-24: Handle a missing maximum in `StringLengthValidator` and `CountValidator`. The core defaults to `PHP_INT_MAX`, which ends up in the error message. Found while testing v13 support.
- 2026-12-24: Support the form framework's `templateVariant: version2`. The field partial always renders `version1` markup. Found while testing v13 support.
- 2026-12-24: Update `publish.yml`: the `ubuntu-20.04` runner no longer exists, so releases are not published to TER. Found while testing v13 support.
