Patches
=======

Patches for the Drupal core, libraries, modules and themes.

Drupal theme patches
--------------------

- `common_design-dropdown-drupal-dependency.patch`: declares `core/drupal` for
  Common Design's dropdown behavior. The user menu and site menu inherit this
  dependency through `common_design/cd-dropdown`. This fixes loading order on
  Drupal 11.5 without relying on core script weights. Applies to Common Design
  9.7.0; remove when the base theme declares the dependency itself.


Drupal core patches
-------------------

The active core patches are rebased for Drupal 11.5:

- `2544110-11.5.x.patch`: preserves non-URI HTML attributes while retaining
  core's strict attribute checks and XSS regression tests.
- `2546212-11.5.x.patch`: adds translation UI for entity display settings;
  its functional test follows the Drupal 11.5 module list and imports.

After changing a patch, run `fin composer patches-relock` and reinstall the
affected package so Composer applies the patch to a clean copy. A no-op
`composer update` does not retry a patch that failed on an earlier installation.

###  Core - core/lib/Drupal/Component/Utility/Xss.php

- `core--drupal--xss-prevent-protocol-stripping-on-datetime-attribute.patch`

  https://www.drupal.org/node/2544110
  Prevent protocol stripping on the [datetime](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/time)
  attribute as it truncates dates like `2020-01-01T:00:00:00` to `00`...


Drupal module patches
---------------------

### Bulk Update Fields

- [Issue #3577732](https://www.drupal.org/project/bulk_update_fields/issues/3577732),
  [MR !21](https://git.drupalcode.org/project/bulk_update_fields/-/merge_requests/21),
  pinned to commit `312233493c6209cb6c5e2218694250cbb8da1b5f`.

  The immutable commit patch URL is declared in `composer.patches.json`, with
  its SHA-256 checksum recorded in `patches.lock.json`. It explicitly marks the
  entity/account parameters nullable and skips null entities in bulk selections.
  Applies to 2.0.0-alpha8; remove when an installed release includes the fix.

###  layout_paragraphs

- `module--layout-paragraphs--display-proper-language-in-preview.patch`

  This ensures the proper version of the entity is displayed in the preview
  when translating: paragraph in the target language if availalble or in the
  source language otherwise.
  Related issue: https://www.drupal.org/project/layout_paragraphs/issues/3182031
  TODO: create new issue on the layout_paragraphs project.
