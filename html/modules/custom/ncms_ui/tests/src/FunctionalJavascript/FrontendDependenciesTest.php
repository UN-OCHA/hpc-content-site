<?php

namespace Drupal\Tests\ncms_ui\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Exercises frontend controls with production JavaScript aggregation enabled.
 */
#[Group('ncms_ui')]
class FrontendDependenciesTest extends WebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['ncms_ui', 'ncms_ui_asset_test'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->config('system.performance')->set('js.preprocess', TRUE)->save();
    $this->drupalLogin($this->drupalCreateUser([], NULL, TRUE));
  }

  /**
   * Tests the publisher breadcrumb, preview sizing and Ajax reload command.
   */
  public function testAggregatedNcmsLibraries(): void {
    // Visit separate pages so one library cannot hide another's missing edge.
    $this->drupalGet('/ncms-asset-test/gin');
    $this->assertAggregatedAssets();
    $this->assertSession()->linkExists('Return to publisher');
    $this->assertSession()->elementAttributeContains('css', '.gin-breadcrumb__list a', 'href', 'publisher=1');
    $this->assertSession()->elementsCount('css', '.gin-breadcrumb__list li', 1);

    $this->drupalGet('/ncms-asset-test/preview');
    $this->assertAggregatedAssets();
    $this->assertJsCondition('document.title === "Dependency preview"');
    $this->assertJsCondition('parseInt(document.querySelector("#node-preview").style.height, 10) >= 300');

    $this->drupalGet('/ncms-asset-test/reload');
    $this->assertAggregatedAssets();
    $this->getSession()->executeScript('document.body.dataset.beforeReload = "true"; Drupal.AjaxCommands.prototype.reloadPage();');
    $this->assertJsCondition('document.readyState === "complete" && !document.body.hasAttribute("data-before-reload")');
    $this->assertSession()->pageTextContains('Reload command fixture');
  }

  /**
   * Tests iframe loading, repeated attachments and removal with aggregation.
   */
  public function testPreviewIframeLifecycle(): void {
    $this->drupalGet('/ncms-asset-test/reload');
    $original_title = $this->getSession()->evaluateScript('document.title');
    $this->drupalGet('/ncms-asset-test/preview');
    $this->assertAggregatedAssets();
    $this->assertJsCondition('parseInt(document.querySelector("#node-preview").style.height, 10) >= 300');

    // A navigating iframe can have a document without a documentElement.
    $this->getSession()->executeScript(<<<'JS'
      const iframe = document.querySelector('#node-preview');
      const frameDocument = iframe.contentDocument;
      const root = frameDocument.documentElement;
      root.remove();
      try {
        Drupal.NcmsNodePreview.resize(jQuery(iframe));
      } finally {
        frameDocument.appendChild(root);
      }
      frameDocument.body.firstElementChild.style.height = '600px';
      JS);
    $this->assertJsCondition('parseInt(document.querySelector("#node-preview").style.height, 10) >= 600');

    // Measure during load dispatch, before a later polling tick can resize it.
    $this->getSession()->executeScript(<<<'JS'
      const iframe = document.querySelector('#node-preview');
      iframe.addEventListener('load', () => {
        window.previewHeightOnLoad = parseInt(iframe.style.height, 10);
      }, {once: true});
      iframe.srcdoc = '<!doctype html><html><body><div style="height: 900px">Reloaded preview</div></body></html>';
      JS);
    $this->assertJsCondition('window.previewHeightOnLoad >= 900');

    $this->getSession()->executeScript('Drupal.attachBehaviors(document);');
    $this->assertJsCondition('document.title === "Dependency preview"');
    $this->getSession()->executeScript(<<<'JS'
      const iframe = document.querySelector('#node-preview');
      Drupal.detachBehaviors(iframe.parentNode, drupalSettings, 'unload');
      iframe.remove();
      Drupal.NcmsNodePreview.resize(jQuery(iframe));
      JS);
    $this->assertSame($original_title, $this->getSession()->evaluateScript('document.title'));
  }

  /**
   * Tests tooltip events and positioning without incidental jQuery imports.
   */
  public function testAggregatedTooltip(): void {
    $this->drupalGet('/ncms-asset-test/tooltip');
    $this->assertAggregatedAssets();
    $this->assertSession()->elementExists('css', '[data-tooltip]')->mouseOver();
    $tooltip = $this->assertSession()->waitForElementVisible('css', '.tooltip:not(.visually-hidden)');
    $this->assertNotNull($tooltip);
    $this->assertSame('Dependency tooltip text', trim($tooltip->getText()));
    $this->assertJsCondition('document.querySelector(".tooltip").style.left !== ""');

    $this->assertSession()->elementExists('css', '#outside-tooltip')->mouseOver();
    $this->assertJsCondition('document.querySelector(".tooltip").classList.contains("visually-hidden")');
  }

  /**
   * Tests Common Design dropdowns, Read more and interactive-content setup.
   */
  public function testAggregatedContentComponents(): void {
    $this->drupalGet('/ncms-asset-test/dropdown');
    $this->assertAggregatedAssets();

    $toggle = $this->assertSession()->waitForElementVisible('css', '[data-cd-toggler][aria-controls="dependency-menu"]');
    $this->assertNotNull($toggle);
    $toggle->click();
    $this->assertSame('true', $toggle->getAttribute('aria-expanded'));
    $toggle->click();
    $this->assertSame('false', $toggle->getAttribute('aria-expanded'));

    $this->drupalGet('/ncms-asset-test/sub-article');
    $this->assertAggregatedAssets();
    $expand = $this->assertSession()->waitForElementVisible('css', '.expand-collapsible');
    $this->assertNotNull($expand);
    $expand->click();
    $this->assertJsCondition('document.querySelector(".collapsed-wrapper").classList.contains("expanded")');
    $this->getSession()->getPage()->clickLink('Collapse content');
    $this->assertJsCondition('!document.querySelector(".collapsed-wrapper").classList.contains("expanded")');

    $this->drupalGet('/ncms-asset-test/interactive');
    $this->assertAggregatedAssets();
    $this->assertJsCondition('getComputedStyle(document.documentElement).getPropertyValue("--scrollbar-width").trim() !== ""');
  }

  /**
   * Confirms the page is exercising generated aggregates, not raw JS files.
   */
  private function assertAggregatedAssets(): void {
    $this->assertTrue($this->config('system.performance')->get('js.preprocess'));
    $this->assertSession()->elementExists('css', 'script[src*="/files/js/js_"]');
  }

}
