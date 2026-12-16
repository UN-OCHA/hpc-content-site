<?php

namespace Drupal\gho_general\StringTranslation;

use Drupal\Core\Routing\AdminContext;
use Drupal\Core\StringTranslation\Translator\TranslatorInterface;

/**
 * Keeps admin interface strings in English before locale lookup runs.
 */
class GhoAdminTranslator implements TranslatorInterface {

  /**
   * Constructs an admin translator.
   *
   * @param \Drupal\Core\Routing\AdminContext $adminContext
   *   The admin context.
   */
  public function __construct(protected AdminContext $adminContext) {}

  /**
   * {@inheritdoc}
   */
  public function getStringTranslation($langcode, $string, $context) {
    // Returning FALSE lets the remaining translators handle frontend strings.
    return $this->adminContext->isAdminRoute() ? $string : FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function reset() {}

}
