<?php

namespace Drupal\Tests\ncms_ui\Functional;

use Drupal\Core\Database\Database;
use Drupal\node\NodeInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\ncms_ui\Traits\ContentTestTrait;

/**
 * Tests access based on content spaces.
 */
abstract class ContentTestBase extends BrowserTestBase {

  use ContentTestTrait;

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'ncms_ui',
    'ncms_ui_test',
  ];

  /**
   * The profile to install as a basis for testing.
   *
   * Using the standard profile as this has a lot of additional configuration.
   *
   * @var string
   */
  protected $profile = 'standard';

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setup(): void {
    parent::setUp();

    // Keep editor markup independent of the profile's default admin theme.
    $this->container->get('theme_installer')->install(['claro']);
    $this->config('system.theme')->set('admin', 'claro')->save();

    // The test helper module provides the article bundle and body field.
    // Add the document structure, content spaces and their reference fields.
    $this->setupDocumentStructure();
    $this->setupContentSpaceStructure();
    $this->addContentSpaceFieldToBundle('article');
    $this->addContentSpaceFieldToBundle('document');

  }

  /**
   * Assert a table entry in content_moderation_state_field_data.
   */
  protected function assertContentModerationTableEntry(NodeInterface $entity) {
    $result = Database::getConnection()->select('content_moderation_state_field_data')
      ->fields('content_moderation_state_field_data', [
        'id',
        'revision_id',
        'content_entity_id',
        'content_entity_revision_id',
      ])
      ->condition('content_entity_id', $entity->id())
      ->execute()
      ->fetchAll();
    $this->assertEquals(1, count($result), 'Table content_moderation_state_field_data contains a single record for the entity.');
  }

}
