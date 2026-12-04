<?php

namespace Drupal\openfed\Form;

use Drupal\Core\State\StateInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\language\LanguageNegotiatorInterface;
use Drupal\openfed\Helper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form for selecting which languages to install.
 */
class SetupLanguagesForm extends FormBase {

  /**
   * Constructs a new SetupLanguagesForm.
   *
   * @param \Drupal\openfed\Helper $openfedHelper
   *   The OpenFed helper service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Extension\ModuleInstallerInterface $moduleInstaller
   *   The module installer service.
   * @param \Drupal\language\LanguageNegotiatorInterface $languageNegotiator
   *   The language negotiator service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   */
  public function __construct(
    protected readonly Helper $openfedHelper,
    protected readonly StateInterface $state,
    protected readonly ModuleInstallerInterface $moduleInstaller,
    protected readonly LanguageNegotiatorInterface $languageNegotiator,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('openfed.helper'),
      $container->get('state'),
      $container->get('module_installer'),
      $container->get('language_negotiator'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'openfed_setup_languages';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#title'] = $this->t('Language Selection');

    $form['regional_list'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Regional languages'),
      '#options' => $this->openfedHelper->getLanguagesList(),
      '#description' => '<p>' . $this->t(
          'When checking a language, a main menu will automatically be created in the menus list for that language, and the menu will be located in the corresponding Navigation area.<br><br>
      If no languages are selected, only the English language will be enabled.<br>Consequently, the main menu will be created for the English language only and will be located in the Navigation area.<br><br>
      Additional languages can be enabled after the installation, but the main menu will then have to be created manually for each language and located in the corresponding area.'
      ) . '</p>',
      '#default_value' => $this->state->get(
        'openfed_regional_list_chosen', [
          'nl',
          'fr',
          'de',
        ]
      ),
    ];

    $form['cookie_and_language_selection'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Language cookie and language selection page'),
      '#description' => '<p>' . $this->t(
          'When checking this option, the language cookie
      and language selection page modules will be automatically configured. This
      means that for determining the language of a page, the following order will
      be used: 1. URL prefix, 2. Language cookie, 3. Language selection page.'
      ) . '</p><p>' .
      $this->t('Note this option is only relevant for sites using multiple languages.') . '</p>',
      '#default_value' => 1,
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Continue'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $regional_enabled = array_filter($form_state->getValue('regional_list'));
    $cookie_and_language_selection = $form_state->getValue('cookie_and_language_selection');
    if (empty($regional_enabled) && !empty($cookie_and_language_selection)) {
      $form_state->setErrorByName(
        'regional_list', $this->t(
        'You chose to enable the language cookie
      and language selection page, but did not select a regional language. Please choose at
      least one regional language.'
      )
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $regional_enabled = array_filter($form_state->getValue('regional_list'));
    $cookie_and_language_selection = $form_state->getValue('cookie_and_language_selection');

    $regional_enabled['en'] = 'en';
    // If there is more than one language or the single one is not English, we
    // should import translations.
    if (count($regional_enabled) > 1) {
      // Set up the translations to import. Translation import happens in
      // install_import_translations_remaining.
      $weight = 0;
      $language_storage = $this->entityTypeManager->getStorage('configurable_language');
      foreach ($regional_enabled as $langcode) {
        $language = $language_storage->load($langcode);
        // Checking if the language is already installed. If so, we just update the
        // weight.
        if (empty($language)) {
          ConfigurableLanguage::createFromLangcode($langcode)
            ->setWeight($weight)
            ->save();
        }
        else {
          $language->setWeight($weight)->save();
        }
        $weight++;
      }

      // Enable Multilingual support.
      // This is being enabled after adding new languages, otherwise
      // content_translation module will throw a warning about adding more
      // languages.
      $this->moduleInstaller->install(['openfed_multilingual']);
    }

    $this->state->set('openfed_regional_list_chosen', array_filter($regional_enabled));

    // Check cookie and language selection option.
    if (!empty($cookie_and_language_selection)) {
      // Enable language cookie and language seleciton page cookies.
      $module_list = [
        'language_cookie',
        'language_selection_page',
      ];
      $this->moduleInstaller->install($module_list);

      // Set negotiation methods and define their order.
      $type = LanguageInterface::TYPE_INTERFACE;
      $enabled_methods = [
        'language-url' => 0,
        'language-cookie' => 1,
        'language-selection-page' => 2,
        'language-selected' => 3,
      ];
      $this->languageNegotiator->saveConfiguration($type, $enabled_methods);
    }
  }

}
