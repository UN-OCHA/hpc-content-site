<?php

namespace Drupal\ncms_ui_asset_test\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Provides minimal markup for exercising production JavaScript libraries.
 */
class AssetTestController extends ControllerBase {

  /**
   * Builds a fixture without unrelated libraries supplying its dependencies.
   */
  public function page(string $scenario): array {
    $build = ['#cache' => ['max-age' => 0]];

    switch ($scenario) {
      case 'gin':
        $build['#attached']['library'][] = 'ncms_ui/ncms_gin';
        $build['#attached']['drupalSettings']['ncms_gin'] = [
          'redirect_url' => '/ncms-asset-test/gin?publisher=1',
          'redirect_label' => 'Return to publisher',
        ];
        $build['breadcrumb'] = [
          '#markup' => '<ol class="gin-breadcrumb__list"><li><a href="/">Original link</a></li><li>Extra breadcrumb</li></ol>',
        ];
        break;

      case 'preview':
        $build['#attached']['library'][] = 'ncms_ui/node_preview';
        $build['iframe'] = [
          '#type' => 'html_tag',
          '#tag' => 'iframe',
          '#attributes' => [
            'id' => 'node-preview',
            'data-page-title' => 'Dependency preview',
            'srcdoc' => '<!doctype html><html><body><div style="height: 300px">Preview content</div></body></html>',
          ],
        ];
        break;

      case 'tooltip':
        $build['outside'] = ['#markup' => '<p id="outside-tooltip">Outside the tooltip</p>'];
        $build['tooltip'] = [
          '#theme' => 'tooltip',
          '#icon' => 'help',
          '#content' => ['#plain_text' => 'Dependency tooltip text'],
        ];
        break;

      case 'reload':
        $build['#attached']['library'][] = 'ncms_ui/ajax_commands';
        $build['content'] = ['#markup' => '<p>Reload command fixture</p>'];
        break;

      case 'dropdown':
        $build['#attached']['library'][] = 'common_design/cd-user-menu';
        $build['content'] = [
          '#type' => 'inline_template',
          '#template' => <<<'TWIG'
            <div>
              <button type="button">Toggle test menu</button>
              <div id="dependency-menu" data-cd-toggable="Test menu" style="--dropdown: true;">
                <a href="#sub-article-title">Menu link</a>
              </div>
            </div>
            TWIG,
        ];
        break;

      case 'sub-article':
        $build['#attached']['library'][] = 'common_design_subtheme/gho-sub-article';
        $build['content'] = [
          '#type' => 'inline_template',
          '#template' => <<<'TWIG'
            <section class="paragraph--type--sub-article" data-article-collapsible="true">
              <article class="gho-sub-article">
                <h2 id="sub-article-title" class="gho-sub-article__title">Sub-article fixture</h2>
                <div class="gho-sub-article__content">
                  <div class="not-collapsible">Introduction</div>
                  <div><p>Content to expand and collapse.</p></div>
                </div>
              </article>
            </section>
            TWIG,
        ];
        break;

      case 'interactive':
        $build['#attached']['library'][] = 'common_design_subtheme/gho-interactive-content';
        $build['content'] = ['#markup' => '<p>Interactive content fixture</p>'];
        break;
    }

    return $build;
  }

}
