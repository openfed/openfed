<?php

namespace Drupal\openfed\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\RouteBuilderInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\openfed\Helper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form for selecting which languages to install.
 */
class SetupMenusForm extends FormBase {

  /**
   * Constructs a new SetupMenusForm.
   *
   * @param \Drupal\openfed\Helper $openfedHelper
   *   The OpenFed helper service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   * @param \Drupal\Core\Routing\RouteBuilderInterface $routerBuilder
   *   The router builder service.
   */
  public function __construct(
    protected readonly Helper $openfedHelper,
    protected readonly StateInterface $state,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly RouteBuilderInterface $routerBuilder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('openfed.helper'),
      $container->get('state'),
      $container->get('entity_type.manager'),
      $container->get('router.builder'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'openfed_install_menu_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#title'] = $this->t('Set up menus');

    $form['menu_list'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Menus'),
      '#options' => $this->openfedHelper->getMenusList(),
      '#description' => $this->t(
        'By checking these options, the menus will automatically be created in the menus list of the website and shown in the corresponding region (either the tools or the footer region).<br><br>
      If no menus are checked, they can still be created after the installation, but they will need to be created and added to the correct region manually.'
      ),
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
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $menu_list = $form_state->getValue('menu_list');

    if (!empty($menu_list)) {
      foreach ($menu_list as $menu_key => $menu_identity) {
        if ($menu_key === $menu_identity) {
          $language_list = $this->state->get('openfed_regional_list_chosen', []);
          foreach ($language_list as $lang) {
            $menu_name = substr($menu_identity, 0, strlen($menu_identity) - 4);
            $menu_name .= strtoupper($lang);
            $menu_title = str_replace('-', ' ', $menu_name);
            $menu_name = strtolower($menu_name);

            // Create custom menus.
            $this->createCustomMenu($menu_name, ucwords($menu_title), '', $lang);
          }
        }
      }

      // Rebuild menu.
      $this->routerBuilder->rebuild();
    }
  }

  /**
   * Create a custom menu.
   *
   * @param string $menu_name
   *   The unique name of the custom menu.
   * @param string $title
   *   The human readable menu title.
   * @param string $description
   *   The custom menu description.
   * @param string $language
   *   The language code for the menu item.
   */
  private function createCustomMenu(string $menu_name, string $title, string $description = '', string $language = 'en'): void {
    $menu = [];
    $menu['id'] = $menu_name;
    $menu['label'] = $title;
    $menu['description'] = $description;
    $menu['langcode'] = $language;
    $menu['locked'] = 0;
    $menu['status'] = 1;
    $this->entityTypeManager->getStorage('menu')->create($menu)->save();
  }

}
