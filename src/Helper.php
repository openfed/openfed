<?php

namespace Drupal\openfed;

use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Helper class to provide some global functions.
 */
class Helper {

  use StringTranslationTrait;

  /**
   * The role ID for the Content Editor role.
   */
  const string CONTENT_EDITOR_ROLE_ID = 'content_editor';

  /**
   * The role ID for the Content Author role.
   */
  const string CONTENT_AUTHOR_ROLE_ID = 'content_author';

  /**
   * The role ID for the Administrator role.
   */
  const string ADMINISTRATOR_ROLE_ID = 'administrator';

  /**
   * The workflow configuration for basic workflow.
   */
  const string WORKFLOW_BASIC_CONFIG = 'basic';

  /**
   * The workflow configuration for advanced workflow.
   */
  const string WORKFLOW_ADVANCED_CONFIG = 'advanced';

  /**
   * Gets the list of potential languages.
   *
   * @return array
   *   The language list.
   */
  public function getLanguagesList(): array {
    // Set the language list. Defined order should be used to set the weight.
    return [
      'nl' => $this->t('Dutch (Nederlands)'),
      'fr' => $this->t('French (Français)'),
      'de' => $this->t('German (Deutsch)'),
    ];
  }

  /**
   * Gets the list of potential menus to enable.
   *
   * @return array
   *   The menus list.
   */
  public function getMenusList(): array {
    return [
      'menu-tools-menu' => $this->t('Tools Menu: placed at the very top of the screen.'),
      'menu-header-menu' => $this->t('Header Menu: placed at the header of the screen.'),
      'menu-main-menu' => $this->t('Main Menu: placed as the primary menu of the site.'),
      'menu-footer-menu' => $this->t('Footer Menu: placed at the very bottom of the screen.'),
    ];
  }

  /**
   * Gets the list of all potential roles to enable.
   *
   * @return array
   *   The roles list.
   */
  public function getRolesList(): array {
    return [
      'configurator' => $this->t('Configurator: Experienced Drupal user, can configure modules.'),
      'user_manager' => $this->t('User Manager: Can create new users and manage their permissions.'),
    ];
  }

  /**
   * Gets the name of all roles available or created by default.
   *
   * @return array
   *   The roles list.
   */
  public function getRoleListDefault(): array {
    return [
      'authenticated' => [
        'label' => 'Authenticated',
        'weight' => 0,
        'required' => TRUE,
        'permissions' => [],
      ],
      'anonymous' => [
        'label' => 'Anonymous',
        'weight' => 1,
        'required' => TRUE,
        'permissions' => [],
      ],
      self::ADMINISTRATOR_ROLE_ID => [
        'label' => 'Administrator',
        'weight' => 2,
        'required' => TRUE,
        'permissions' => [],
      ],
      'builder' => [
        'label' => 'Builder',
        'weight' => 3,
        'required' => TRUE,
        'permissions' => [],
      ],
      'configurator' => [
        'label' => 'Configurator',
        'weight' => 4,
        'required' => FALSE,
        'permissions' => [],
      ],
      self::CONTENT_AUTHOR_ROLE_ID => [
        'label' => 'Content Author',
        'weight' => 5,
        'required' => FALSE,
        'permissions' => [],
      ],
      self::CONTENT_EDITOR_ROLE_ID => [
        'label' => 'Content Editor',
        'weight' => 6,
        'required' => TRUE,
        'permissions' => [],
      ],
      'user_manager' => [
        'label' => 'User Manager',
        'weight' => 7,
        'required' => FALSE,
        'permissions' => [],
      ],
    ];
  }

  /**
   * Gets a list of Workflow options to set up.
   *
   * @return array
   *   The workflow option list.
   */
  public function getWorkflowList(): array {
    return [
      self::WORKFLOW_BASIC_CONFIG => $this->t(
        'Basic configuration: there will be
      "Draft", "Archived" and "Published" states and content editor can change
      transitions from one to another.'
      ),
      self::WORKFLOW_ADVANCED_CONFIG => $this->t(
        'Advanced configuration: in adition
      to the basic configuration, there will be a "Needs review" state and a
      new role "Content Author" will be created. The Content Author will be
      able only to promote the content from "Draft" to "Needs review" and from
      "Archived" to "Draft". It\'s up to the Content Editor to manage
      transitions between all the states.'
      ),
    ];
  }

}
