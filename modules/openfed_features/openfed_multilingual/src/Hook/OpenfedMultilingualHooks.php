<?php

namespace Drupal\openfed_multilingual\Hook;

use Drupal\Core\Url;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;

/**
 * Hook implementations for openfed_multilingual.
 */
class OpenfedMultilingualHooks {

  /**
   * Constructs a new OpenfedMultilingualHooks object.
   *
   * @param \Drupal\Core\Routing\RouteMatchInterface $routeMatch
   *   The route match service.
   */
  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
  ) {}

  /**
   * Implements hook_language_switch_links_alter().
   *
   * This will override language switch block links, removing the link and
   * setting a "disabled" class on non-translated content.
   */
  #[Hook('language_switch_links_alter')]
  public function languageSwitchLinksAlter(array &$links, $type, $path): void {
    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface) {
      foreach ($links as $langcode => $link) {
        if ($node && !array_key_exists($langcode, $node->getTranslationLanguages(TRUE)) || $node->getTranslation($langcode) && !$node->getTranslation($langcode)
          ->access('view')
        ) {
          // Set the URL to a non-link to disable the language switch for
          // untranslated content.
          $links[$langcode]['url'] = new Url('<nolink>');
          // And do something with attributes (eg. add class).
          $links[$langcode]['attributes']['class'][] = 'disabled';
        }
      }
    }
  }

}
