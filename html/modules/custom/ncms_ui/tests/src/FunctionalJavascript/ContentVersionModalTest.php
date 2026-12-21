<?php

namespace Drupal\Tests\ncms_ui\FunctionalJavascript;

use Drupal\ncms_ui\Entity\ContentInterface;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the revision comparison modal.
 */
#[Group('ncms_ui')]
class ContentVersionModalTest extends ContentTestBaseJavascript {

  /**
   * Tests that comparing revisions opens the visual diff in a modal.
   */
  public function testRevisionDiffModal() {
    $this->config('system.performance')->set('js.preprocess', TRUE)->save();
    $content_space = $this->createContentSpace();
    $node = $this->createArticleInContentSpace('Article with revisions', $content_space->id(), NodeInterface::NOT_PUBLISHED);
    $this->assertInstanceOf(ContentInterface::class, $node);

    $node->set('body', 'Updated body');
    $node->setNewRevision(TRUE);
    $node->save();

    $this->drupalLogin($this->createEditorUserWithContentSpaces([
      $content_space,
    ]));
    $versions_url = '/node/' . $node->id() . '/revisions';
    $this->drupalGet($versions_url);
    $original_title = $this->getSession()->evaluateScript('document.title');

    $assert_session = $this->assertSession();
    $assert_session->buttonExists('Compare selected versions');
    for ($opening = 0; $opening < 2; $opening++) {
      // WebDriver can fail to click the button below the responsive table.
      $this->getSession()->executeScript('document.getElementById("edit-submit").click();');
      $this->waitForAjaxToFinish();

      $modal = $assert_session->waitForElementVisible('css', '#drupal-modal');
      $this->assertNotEmpty($modal);
      $assert_session->elementTextContains('css', '.ui-dialog-title', 'Changes to Article with revisions');
      $iframe = $assert_session->elementExists('css', '#drupal-modal iframe#node-preview');
      $this->assertStringContainsString('/node/' . $node->id() . '/revisions/view/', $iframe->getAttribute('src'));
      $assert_session->elementExists('css', 'script[src*="/files/js/js_"]');

      // Finish the iframe response before closing or test database cleanup.
      $this->assertJsCondition(<<<'JS'
        (() => {
          const iframe = document.querySelector('#node-preview');
          const frameDocument = iframe?.contentDocument;
          return frameDocument?.readyState === 'complete'
            && frameDocument.body.textContent.includes('Updated body')
            && parseInt(iframe.style.height, 10) > 0;
        })()
        JS);
      $assert_session->elementExists('css', '.ui-dialog-titlebar-close')->click();
      $this->assertJsCondition('!document.querySelector("#node-preview")');
      $this->assertSame($original_title, $this->getSession()->evaluateScript('document.title'));
    }

    $assert_session->addressEquals($versions_url);
  }

}
