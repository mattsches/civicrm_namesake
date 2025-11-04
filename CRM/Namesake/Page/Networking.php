<?php

declare(strict_types=1);

use Civi\API\Exception\UnauthorizedException;
use CRM_Namesake_ExtensionUtil as E;

class CRM_Namesake_Page_Networking extends CRM_Core_Page
{
  /**
   * @throws UnauthorizedException
   * @throws CRM_Core_Exception
   */
  public function run(): void
  {
    CRM_Utils_System::setTitle(E::ts('Best-connected Contacts'));

    /** @var CRM_Namesake_NetworkContacts $class */
    $class = E::findClass('NetworkContacts');
    $contacts = $class::findNetwork();
    $this->assign('contacts', $contacts);

    parent::run();
  }
}
