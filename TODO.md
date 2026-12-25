# TODO

- 2026-12-24: Support the form framework's `templateVariant: version2`. The field partial always renders `version1` markup in TYPO3 v13. Found while testing v13 support.
- 2026-12-24: Register the form YAML without TypoScript before supporting TYPO3 v15, which removes `yamlConfigurations`. The auto-discovery of v14.2 applies to all sites, so keep the opt-in per site. Found while adding v14 support.
- 2026-12-25: Use the error code of the server for empty values. The server reports 1221560718 for an empty text field, both variants show the message of 1221560910, so a form that only translates the first one shows different texts. Found while using the translation files of the form.
- 2026-12-25: Correct how to switch to Parsley in the section `Development` of `README.md`. The dependency moved from the set of the site package to the site configuration. Found while adding inline errors.
