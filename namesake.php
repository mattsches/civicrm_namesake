<?php

declare(strict_types=1);

require_once 'namesake.civix.php';

use Civi\Api4\Individual;
use CRM_Namesake_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function namesake_civicrm_config(&$config): void
{
  _namesake_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function namesake_civicrm_install(): void
{
  _namesake_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function namesake_civicrm_enable(): void
{
  _namesake_civix_civicrm_enable();
}

function namesake_civicrm_pre($op, $objectName, $id, &$params): void
{
  if ($op !== 'edit' || $objectName !== 'Individual') {
    return;
  }
  $matchingIndividuals = Individual::get()
    ->addWhere('first_name', '=', $params['first_name'])
    ->addWhere('is_deleted', '=', FALSE)
    ->execute();
  if ($matchingIndividuals->count() > 1) {
    $params['first_name'] = sprintf('%s (one of %d)', $params['first_name'], $matchingIndividuals->count() + 1);
  }
}

function namesake_civicrm_navigationMenu(&$menu): void
{
  _namesake_civix_insert_navigation_menu($menu, 'Contacts', [
    'label' => E::ts('Best-connected Contacts'),
    'name' => 'networking',
    'url' => 'civicrm/networking',
    'permission' => 'access CiviCRM',
    'operator' => 'OR',
    'separator' => 0,
  ]);
  _namesake_civix_navigationMenu($menu);
}
