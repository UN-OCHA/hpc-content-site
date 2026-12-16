<?php

namespace Drupal\Tests\gho_general\Unit\StringTranslation;

use Drupal\Core\Language\LanguageDefault;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\StringTranslation\TranslationManager;
use Drupal\Core\StringTranslation\Translator\TranslatorInterface;
use Drupal\gho_general\StringTranslation\GhoAdminTranslator;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests English admin strings and frontend translation fallback.
 */
#[Group('gho_general')]
class GhoAdminTranslatorTest extends UnitTestCase {

  /**
   * Tests that admin routes bypass locale lookup.
   */
  public function testAdminRoutesUseOriginalString(): void {
    $admin_context = $this->createMock(AdminContext::class);
    $admin_context->method('isAdminRoute')->willReturn(TRUE);

    $translator = new GhoAdminTranslator($admin_context);
    $this->assertSame('Original string', $translator->getStringTranslation('fr', 'Original string', ''));

    $locale = $this->createMock(TranslatorInterface::class);
    $locale->expects($this->never())->method('getStringTranslation');
    $manager = new TranslationManager(new LanguageDefault(['id' => 'en']));
    $manager->addTranslator($locale);
    $manager->addTranslator($translator, 1000);

    $this->assertSame('Original string', (string) $manager->translate('Original string', [], ['langcode' => 'fr']));
  }

  /**
   * Tests that frontend routes still use the remaining translators.
   */
  public function testFrontendRoutesUseLocaleTranslation(): void {
    $admin_context = $this->createMock(AdminContext::class);
    $admin_context->method('isAdminRoute')->willReturn(FALSE);

    $translator = new GhoAdminTranslator($admin_context);
    $this->assertFalse($translator->getStringTranslation('fr', 'Original string', ''));

    $locale = $this->createMock(TranslatorInterface::class);
    $locale->expects($this->once())->method('getStringTranslation')
      ->with('fr', 'Original string', '')
      ->willReturn('Translated string');
    $manager = new TranslationManager(new LanguageDefault(['id' => 'en']));
    $manager->addTranslator($locale);
    $manager->addTranslator($translator, 1000);

    $this->assertSame('Translated string', (string) $manager->translate('Original string', [], ['langcode' => 'fr']));
  }

}
