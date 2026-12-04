<?php

namespace Drupal\openfed_svg_file;

/**
 * Provides predefined SVG output types.
 */
final class OutputTypeOptions {

  /**
   * Returns the available SVG output types.
   */
  public static function getOptions(): array {
    return [
      'image' => t('Image'),
      'embed' => t('Embed'),
      'object' => t('Object'),
      'iframe' => t('Iframe'),
      'inline' => t('Inline'),
    ];
  }

}
