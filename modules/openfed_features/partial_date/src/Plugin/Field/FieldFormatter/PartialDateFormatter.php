<?php

namespace Drupal\partial_date\Plugin\Field\FieldFormatter;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\partial_date\PartialDateFormatterInterface;
use Drupal\partial_date\Plugin\Field\FieldType\PartialDateTimeItem;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Plugin implementation for Partial Date formatter.
 */
#[FieldFormatter(
  id: 'partial_date_formatter',
  label: new TranslatableMarkup('Default'),
  description: new TranslatableMarkup('Display partial date.'),
  field_types: ['partial_date'],
)]
class PartialDateFormatter extends FormatterBase implements ContainerFactoryPluginInterface {

  /**
   * The partial date formatter.
   */
  protected PartialDateFormatterInterface $dateFormatter;

  /**
   * The entity type manager service.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The time service.
   */
  protected TimeInterface $time;

  /**
   * Constructs a partial date formatter.
   *
   * @param string $plugin_id
   *   The plugin_id for the formatter.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The definition of the field to which the formatter is associated.
   * @param array $settings
   *   The formatter settings.
   * @param string $label
   *   The formatter label display setting.
   * @param string $view_mode
   *   The view mode.
   * @param array $third_party_settings
   *   Any third party settings.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\partial_date\PartialDateFormatterInterface $date_formatter
   *   The partial date formatter.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   */
  public function __construct($plugin_id, $plugin_definition, FieldDefinitionInterface $field_definition, array $settings, $label, $view_mode, array $third_party_settings, EntityTypeManagerInterface $entity_type_manager, PartialDateFormatterInterface $date_formatter, TimeInterface $time) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $label, $view_mode, $third_party_settings);
    $this->entityTypeManager = $entity_type_manager;
    $this->dateFormatter = $date_formatter;
    $this->time = $time;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new self(
      $plugin_id,
      $plugin_definition,
      $configuration['field_definition'],
      $configuration['settings'],
      $configuration['label'],
      $configuration['view_mode'],
      $configuration['third_party_settings'],
      $container->get('entity_type.manager'),
      $container->get('partial_date.formatter'),
      $container->get('datetime.time')
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return [
      'use_override' => 'none',
      'format' => 'short',
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $elements = [];

    $elements['use_override'] = [
      '#type' => 'checkbox_with_options',
      '#title' => $this->t('Use date descriptions (if available)'),
      '#default_value' => $this->getSetting('use_override'),
      '#options' => $this->overrideOptions(),
      '#checkbox_value' => 'none',
      '#description' => $this->t('This setting allows date values to be replaced with user specified date descriptions, if applicable.'),
    ];
    $elements['format'] = [
      '#title' => $this->t('Partial date format'),
      '#type' => 'select',
      '#default_value' => $this->getSetting('format'),
      '#required' => TRUE,
      '#options' => $this->formatOptions(),
      '#description' => $this->t('You can use any of the predefined partial date formats. Or, you can configure partial date formats <a href=":config">here</a>.', [':config' => '/admin/config/regional/partial-date-formats']),
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $summary = [];

    if ($this->getSetting('use_override') != 'none') {
      $overrides = $this->overrideOptions();
      $summary[] = $this->t('User text: @override', ['@override' => $overrides[$this->getSetting('use_override')]]);
    }

    $types = $this->formatOptions();
    $example = $this->dateFormatter->format($this->generateExampleDate(), $this->getFormat());
    $summary[] = $this->t(
      'Format: @format - @example', [
        '@format' => $types[$this->getSetting('format')],
        '@example' => $example,
      ]
    );

    return $summary;
  }

  /**
   * Returns the available override options.
   */
  protected function overrideOptions(): array {
    return [
      'none' => $this->t('Use date only', [], ['context' => 'datetime']),
      'short' => $this->t('Use short description', [], ['context' => 'datetime']),
      'long' => $this->t('Use long description', [], ['context' => 'datetime']),
      'long_short' => $this->t('Use long or short description', [], ['context' => 'datetime']),
      'short_long' => $this->t('Use short or long description', [], ['context' => 'datetime']),
    ];
  }

  /**
   * Returns the available format options.
   *
   * @return array
   *   An array of format options.
   */
  protected function formatOptions(): array {
    $formats = $this->entityTypeManager->getStorage('partial_date_format')
      ->loadMultiple();
    $options = [];
    foreach ($formats as $key => $format) {
      $options[$key] = $format->label();
    }
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $element = [];
    foreach ($items as $delta => $item) {
      $override = $this->getTextOverride($item);
      if ($override) {
        $element[$delta] = ['#markup' => $override];
      }
      else {
        $from = $item->from;
        if ($from) {
          $element[$delta] = [
            '#theme' => 'partial_date',
            '#date' => $from,
            '#format' => $this->getFormat(),
          ];
        }
        else {
          $element[$delta] = ['#markup' => $this->t('N/A')];
        }
      }
    }
    return $element;
  }

  /**
   * Returns the configured partial date format.
   *
   * @return \Drupal\partial_date\Entity\PartialDateFormatInterface
   *   The partial date format entity.
   */
  protected function getFormat() {
    return $this->entityTypeManager->getStorage('partial_date_format')
      ->load($this->getSetting('format'));
  }

  /**
   * Returns the text override for the given item, if applicable.
   *
   * @param \Drupal\partial_date\Plugin\Field\FieldType\PartialDateTimeItem $item
   *   The partial date time item.
   *
   * @return string
   *   The text override.
   */
  protected function getTextOverride(PartialDateTimeItem $item) {
    $override = '';
    switch ($this->getSetting('use_override')) {
      case 'short':
        if (strlen($item->txt_short)) {
          $override = $item->txt_short;
        }
        break;

      case 'long':
        if (strlen($item->txt_long)) {
          $override = $item->txt_long;
        }
        break;

      case 'long_short':
        if (strlen($item->txt_long)) {
          $override = $item->txt_long;
        }
        elseif (strlen($item->txt_short)) {
          $override = $item->txt_short;
        }
        break;

      case 'short_long':
        if (strlen($item->txt_short)) {
          $override = $item->txt_short;
        }
        elseif (strlen($item->txt_long)) {
          $override = $item->txt_long;
        }
        break;
    }
    return $override;
  }

  /**
   * Generates a date component from the specified timestamp and timezone.
   *
   * This is used for demonstration purposes only and may fall back to the
   * request timestamp and site timezone.
   *
   * This could throw errors if the timestamp is outside PHP's native date
   * range.
   */
  public function generateExampleDate($timestamp = 0, $timezone = NULL): array|false {
    // PHP Date should handle any integer, but outside of the int range, 0 is
    // returned by intval(). On 32 bit systems this is Fri, 13 Dec 1901 20:45:54
    // and Tue, 19 Jan 2038 03:14:07 GMT.
    $timestamp = intval($timestamp);
    if (!$timestamp) {
      $timestamp = $this->time->getRequestTime();
    }
    if (!$timezone) {
      // $timezones = partial_date_granularity_field_options('timezone');
      // $timezone = $timezones[rand(0, count($timezones) - 1)];
      $timezone = partial_date_timezone_handling_correlation('UTC', 'site');
    }
    try {
      $tz = new \DateTimeZone($timezone);
      $date = new \DateTime('@' . $timestamp, $tz);
      if ($date) {
        return [
          'year' => $date->format('Y'),
          'month' => $date->format('n'),
          'day' => $date->format('j'),
          'hour' => $date->format('G'),
          'minute' => $date->format('i'),
          'second' => $date->format('s'),
          'timezone' => $timezone,
        ];
      }
    }
    catch (\Exception $e) {
    }

    return FALSE;
  }

}
