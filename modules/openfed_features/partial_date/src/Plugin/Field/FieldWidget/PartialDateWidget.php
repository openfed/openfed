<?php

namespace Drupal\partial_date\Plugin\Field\FieldWidget;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an widget for Partial Date fields.
 */
#[FieldWidget(
  id: 'partial_date_widget',
  label: new TranslatableMarkup('Partial date and time'),
  field_types: ['partial_date'],
)]
class PartialDateWidget extends WidgetBase implements ContainerFactoryPluginInterface {

  /**
   * The configuration factory.
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a PartialDateWidget object.
   *
   * @param string $plugin_id
   *   The plugin_id for the widget.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The definition of the field to which the widget is associated.
   * @param array $settings
   *   The widget settings.
   * @param array $third_party_settings
   *   Any third party settings.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   */
  public function __construct($plugin_id, $plugin_definition, FieldDefinitionInterface $field_definition, array $settings, array $third_party_settings, ConfigFactoryInterface $config_factory) {
    parent::__construct($plugin_id, $plugin_definition, $field_definition, $settings, $third_party_settings);
    $this->configFactory = $config_factory;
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
      $configuration['third_party_settings'],
      $container->get('config.factory')
    );
  }

  /**
   * Determines if the field has time components.
   */
  public function hasTime(): bool {
    return $this->getFieldSetting('has_time') && $this->getSetting('has_time');
  }

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $config = $this->configFactory->get('partial_date.settings');
    $item = $items[$delta];

    $help_txt = $this->getSetting('help_txt');

    $components = $this->getSetting('components');
    $this->filterComponents($components);

    $element['#theme_wrappers'][] = 'form_element';

    $element['from'] = [
      '#type' => 'partial_datetime_element',
      '#title' => $this->t('Date'),
      '#title_display' => 'invisible',
      '#default_value' => $item->from,
      '#field_sufix' => '',
      '#granularity' => $components,
      '#minimum_components' => $this->getFieldSetting('minimum_components')['from']['granularity'],
      '#component_styles' => $config->get('partial_date_component_field_inline_styles'),
      '#increments' => $this->getSetting('increments'),
    ];

    $element['#component_help'] = $help_txt['components'];

    $element['txt'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['container-inline']],
    ];
    $txt_element = [
      '#type' => 'textfield',
      '#title' => $this->t('Text override'),
      '#title_display' => 'invisible',
      '#maxlength' => 255,
    ];
    if (!empty($this->getSetting('txt_long'))) {
      $element['txt']['long'] = $txt_element + [
        '#id' => 'txt_long',
        '#placeholder' => $help_txt['txt_long'],
        '#default_value' => $item->txt_long,
        '#size' => 80,
      ];
    }
    if (!empty($this->getSetting('txt_short'))) {
      $element['txt']['short'] = $txt_element + [
        '#id' => 'txt_short',
        '#placeholder' => $help_txt['txt_short'],
        '#default_value' => $item->txt_short,
        '#maxlength' => 100,
        '#size' => 40,
      ];
    }

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    $components = array_fill_keys(partial_date_component_keys(), 1);
    return [
      'txt_short' => FALSE,
      'txt_long' => FALSE,
      'has_time' => TRUE,
      'year_estimates_values' => '',
      'tz_handling' => 'none',
      'components' => $components,
      'increments' => [
        'second' => 1,
        'minute' => 1,
      ],
      'help_txt' => [
        'components' => '',
        'txt_short' => new TranslatableMarkup('Short description of date'),
        'txt_long' => new TranslatableMarkup('Longer description of date'),
      ],
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    // debug_only:     var_dump($this->settings);.
    $elements = [];
    $elements['txt_long'] = [
      '#type' => 'checkbox',
      '#id' => 'txt_long',
      '#title' => $this->t('Provide a textfield for collection of a long description of the date'),
      '#default_value' => $this->getSetting('txt_long'),
    ];
    $elements['txt_short'] = [
      '#type' => 'checkbox',
      '#id' => 'txt_short',
      '#title' => $this->t('Provide a textfield for collection of a short description of the date'),
      '#default_value' => $this->getSetting('txt_short'),
    ];
    $elements['has_time'] = [
      '#type' => 'checkbox',
      '#id' => 'has_time',
      '#title' => $this->t('Show time components'),
      '#default_value' => $this->hasTime(),
      '#description' => $this->t('Clear if not interested in holding time. Check to make time controls available.'),
      '#disabled' => !$this->getFieldSetting('has_time'),
    ];
    // Ensure that if field does not allow time specification, the option is
    // not available!
    if (!$this->getFieldSetting('has_time')) {
      $elements['has_time']['#type'] = 'value';
      $elements['has_time']['#value'] = 0;
      $this->setSetting('has_time', 0);
    }
    // Java Script markers to dynamically hide form elements based on the
    // above checkboxes.
    $statesVisible_HasTime = [
      'visible' => [
        ':input[id="has_time"]' => ['checked' => TRUE],
      ],
    ];
    $elements['components'] = [
      '#type' => 'partial_date_components_element',
      '#title' => $this->t('Date components'),
      '#default_value' => $this->getSetting('components'),
      '#show_time' => $this->getFieldSetting('has_time'),
      '#description' => $this->t('Select the date attributes to collect and store.'),
      '#time_states' => $statesVisible_HasTime,
    ];

    if ($this->getFieldSetting('has_time')) {
      $tz_options = $this->getTimezoneOptions();
      $elements['tz_handling'] = [
        '#type' => 'select',
        '#title' => $this->t('Time zone handling'),
        '#default_value' => $this->getSetting('tz_handling'),
        '#options' => $tz_options,
        '#required' => TRUE,
        '#description' => $this->t('Currently, this is only informative; not used in any calculations. <br>')
        . $this->t('Only %date handling option will render the timezone selector to users.', ['%date' => $tz_options['date']]),
        '#states' => $statesVisible_HasTime,
      ];
      $incremtOptions = array_combine([1, 2, 5, 10, 15], [1, 2, 5, 10, 15]);
      $increments = $this->getSetting('increments');
      $elements['increments'] = [];
      $elements['increments']['minute'] = [
        '#type' => 'select',
        '#title' => $this->t('Minute increments'),
        '#default_value' => $increments['minute'],
        '#options' => $incremtOptions,
        '#required' => TRUE,
        '#states' => $statesVisible_HasTime,
      ];
      $elements['increments']['second'] = [
        '#type' => 'select',
        '#title' => $this->t('Second increments'),
        '#default_value' => $increments['second'],
        '#options' => $incremtOptions,
        '#required' => TRUE,
        '#states' => $statesVisible_HasTime,
      ];
    }
    $elements['help_txt'] = $this->buildHelpTxtElement();
    return $elements;
  }

  /**
   * Builds the help text element.
   */
  protected function buildHelpTxtElement(): array {
    $element = [
      '#tree' => TRUE,
      '#type' => 'fieldset',
      '#title' => $this->t('Inline help'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
      '#description' => $this->t('This provides additional help per component, or a way to override the default description text.'),
    ];

    $help_txt = $this->getSetting('help_txt');
    $element['components'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Date components'),
      '#default_value' => $help_txt['components'],
      '#rows' => 3,
      '#description' => $this->t('Instructions to present under the date or date range components. No help shown by default.'),
    ];
    $element['txt_short'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Short date description'),
      '#default_value' => $help_txt['txt_short'],
      '#description' => $this->t('Instructions to present for short date description (if used). Default is %default', ['%default' => $this->t('Short date description')]),
      '#states' => [
        'visible' => [
          ':input[id="txt_short"]' => ['checked' => TRUE],
        ],
      ],
    ];
    $element['txt_long'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Long date description'),
      '#default_value' => $help_txt['txt_long'],
      '#description' => $this->t('Instructions to present for long date description (if used). Default is %default', ['%default' => $this->t('Longer description of date')]),
      '#states' => [
        'visible' => [
          ':input[id="txt_long"]' => ['checked' => TRUE],
        ],
      ],
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $summary = [];
    $has_time = $this->hasTime();

    if ($has_time) {
      $timezone = $this->getSetting('tz_handling');
      if ($timezone == 'none') {
        $summary[] = $this->t('No timezone translations');
      }
      else {
        $summary[] = $this->t('Timezone handling: @timezone', ['@timezone' => $this->getTimezoneOptions()[$timezone]]);
      }
    }
    elseif ($this->getFieldSetting('has_time')) {
      $summary[] = $this->t('Date only');
    }

    $exclude = [];
    if (!$has_time) {
      $exclude = ['hour', 'minute', 'second', 'timezone'];
    }
    $components = partial_date_components($exclude);
    $from_components = array_filter($this->getSetting('components'));
    if (!empty($from_components)) {
      $available_components = [];
      foreach ($components as $key => $label) {
        if (!empty($from_components[$key])) {
          $available_components[] = $label;
        }
      }
      $summary[] = $this->t('Available components: @components', ['@components' => implode(', ', $available_components)]);
    }
    if ($this->getSetting('txt_short') || $this->getSetting('txt_long')) {
      $summary[] = $this->t('Allow text override');
    }
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    // Prepare field components from form element.
    $field = [];
    foreach ($values as $delta => $value) {
      $value += [
        'txt' => [],
        'from' => '',
      ];
      $field[$delta] = [];
      if (!empty($value['txt'])) {
        $field[$delta]['txt_short'] = $value['txt']['short'] ?: NULL;
        $field[$delta]['txt_long'] = $value['txt']['long'] ?: NULL;
      }
      foreach (partial_date_components() as $key => $label) {
        if (!empty($value['from'][$key])) {
          $field[$delta][$key] = $value['from'][$key];
        }
      }
    }
    return $field;
  }

  /**
   * Returns an array of timezone handling options.
   *
   * @return array
   *   An array of options for timezone handling.
   */
  protected function getTimezoneOptions(): array {
    return [
      'none' => new TranslatableMarkup('No timezone conversion'),
      'date' => new TranslatableMarkup('User selectable', [], ['context' => 'datetime']),
      'site' => new TranslatableMarkup("Site's timezone"),
      'user' => new TranslatableMarkup("User's account timezone"),
      'utc' => new TranslatableMarkup('UTC', [], ['context' => 'datetime']),
    ];
  }

  /**
   * Filters the list of components that will be selectable in the widget.
   *
   * @param array $components
   *   An array of components, passed by reference.
   */
  protected function filterComponents(array &$components) {
    // Do not filter the timezone if it is a minimum component.
    $minimum_components = $this->getFieldSetting('minimum_components');
    $tz_handling = $this->getSetting('tz_handling');
    if (!$minimum_components['from']['granularity']['timezone'] && $tz_handling !== 'none' && $tz_handling !== 'date') {
      unset($components['timezone']);
    }
  }

}
