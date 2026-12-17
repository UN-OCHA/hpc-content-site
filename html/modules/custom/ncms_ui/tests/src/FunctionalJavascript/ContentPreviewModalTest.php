<?php

namespace Drupal\Tests\ncms_ui\FunctionalJavascript;

use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests article previews with JavaScript aggregation enabled.
 */
#[Group('ncms_ui')]
class ContentPreviewModalTest extends ContentTestBaseJavascript {

  /**
   * Tests opening, closing and reopening a preview without reloading the page.
   */
  public function testArticlePreviewModal(): void {
    $this->config('system.performance')->set('js.preprocess', TRUE)->save();
    $content_space = $this->createContentSpace();
    $node = $this->createArticleInContentSpace('Article preview', $content_space->id(), NodeInterface::NOT_PUBLISHED);
    $node->set('body', 'Preview body');
    $node->save();

    $this->drupalLogin($this->createEditorUserWithContentSpaces([
      $content_space,
    ]));
    $edit_url = '/node/' . $node->id() . '/edit';
    $this->drupalGet($edit_url);
    $original_title = $this->getSession()->evaluateScript('document.title');
    $assert_session = $this->assertSession();
    $this->assertNotNull($assert_session->waitForElementVisible('css', '.ck-editor__editable'));

    for ($opening = 0; $opening < 2; $opening++) {
      $this->getSession()->getPage()->pressButton('Preview');
      $this->waitForAjaxToFinish();
      $this->assertNotNull($assert_session->waitForElementVisible('css', '#drupal-modal'));
      $assert_session->elementTextContains('css', '.ui-dialog-title', 'Preview: Article preview');
      $iframe = $assert_session->elementExists('css', '#drupal-modal iframe#node-preview');
      $this->assertStringContainsString('/node/preview/', $iframe->getAttribute('src'));
      $assert_session->elementExists('css', 'script[src*="/files/js/js_"]');

      // Finish the iframe response before closing or test database cleanup.
      $this->assertJsCondition(<<<'JS'
        (() => {
          const iframe = document.querySelector('#node-preview');
          const frameDocument = iframe?.contentDocument;
          return frameDocument?.readyState === 'complete'
            && frameDocument.body.textContent.includes('Preview body')
            && parseInt(iframe.style.height, 10) > 0;
        })()
        JS);
      $this->assertSame($iframe->getAttribute('data-page-title'), $this->getSession()->evaluateScript('document.title'));
      $assert_session->elementExists('css', '.ui-dialog-titlebar-close')->click();
      $this->assertJsCondition('!document.querySelector("#node-preview")');
      $this->assertSame($original_title, $this->getSession()->evaluateScript('document.title'));
    }
    $assert_session->addressEquals($edit_url);
  }

}
