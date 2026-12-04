<?php

namespace Drupal\openfed\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\openfed\Helper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form for selecting which roles to install.
 */
class SetupRolesForm extends FormBase {

  /**
   * Constructs a new SetupRolesForm.
   *
   * @param \Drupal\openfed\Helper $openfedHelper
   *   The OpenFed helper service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\Core\Extension\ModuleInstallerInterface $moduleInstaller
   *   The module installer service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   */
  public function __construct(
    protected readonly Helper $openfedHelper,
    protected $configFactory,
    protected readonly ModuleInstallerInterface $moduleInstaller,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('openfed.helper'),
      $container->get('config.factory'),
      $container->get('module_installer'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'openfed_install_role_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#title'] = $this->t('Set up roles');

    $form['role_list'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Roles'),
      '#options' => $this->openfedHelper->getRolesList(),
      '#description' => $this->t(
        'By selecting the roles, the roles and their associated set of permissions will be automatically created.<br><br>
      They can also be created after the installation, but the set of permissions will have to be defined manually.'
      ),
    ];

    $form['workflow_option'] = [
      '#type' => 'radios',
      '#title' => $this->t('Workflow settings'),
      '#options' => $this->openfedHelper->getWorkflowList(),
      '#default_value' => Helper::WORKFLOW_BASIC_CONFIG,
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
    $roles = array_filter($form_state->getValue('role_list'));
    $workflow_option = $form_state->getValue('workflow_option');

    $openfed_roles = $this->openfedHelper->getRoleListDefault();
    $role_storage = $this->entityTypeManager->getStorage('user_role');

    foreach ($openfed_roles as $role_id => $role) {
      if ($role['required'] || isset($roles[$role_id])) {
        $new_role = [
          'id' => $role_id,
          'label' => $role['label'],
          'langcode' => 'en',
          'status' => 1,
          'weight' => $role['weight'],
          'permissions' => [],
        ];

        // Create role.
        if (!$role_storage->load($new_role['id'])) {
          $role_storage->create($new_role)->save();
        }
      }
    }

    // Check selected workflow options to enable role and set configuration.
    if (!empty($workflow_option) && $workflow_option == Helper::WORKFLOW_ADVANCED_CONFIG) {
      // Remove the default openfed_workflow configuration to be re-created
      // during install process of openfed_workflow module.
      $this->configFactory->getEditable('workflows.workflow.openfed_workflow')
        ->delete();
      // Enable Advanced Workflow configuration.
      $this->moduleInstaller->install(['openfed_workflow']);
    }

    // For user managers, we just need to add a new permission to assign user
    // manager roles.
    $user_manager_role_conf = 'user.role.user_manager';
    $user_manager_new_permissions = [
      'assign user_manager role',
    ];
    $config = $this->configFactory->getEditable($user_manager_role_conf);
    $config->set(
      'permissions',
      array_merge($config->get('permissions'), $user_manager_new_permissions)
    );
    $config->save();

    // It's required that user 1 is set with Administratior role.
    $user_admin = $this->entityTypeManager->getStorage('user')->load(1);
    if ($user_admin) {
      $user_admin->addRole(Helper::ADMINISTRATOR_ROLE_ID);
      $user_admin->save();
    }
  }

}
