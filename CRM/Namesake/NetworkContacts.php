<?php

declare(strict_types=1);

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\Contact;
use Civi\Api4\Generic\AbstractEntity;
use Civi\Api4\Generic\BasicGetFieldsAction;

class CRM_Namesake_NetworkContacts extends AbstractEntity
{

  /**
   * @throws CRM_Core_Exception
   * @throws UnauthorizedException
   */
  public static function findNetwork(): array
  {
    $network = [];
    $query = Contact::get()
      ->addSelect('id', 'b.id', 'c.id', 'd.id')
      ->addJoin('Relationship AS r1', 'LEFT', ['id', '=', 'r1.contact_id_a'])
      ->addJoin('Contact AS b', 'LEFT', ['b.id', '=', 'r1.contact_id_b'])
      ->addJoin('Relationship AS r2', 'LEFT', ['b.id', '=', 'r2.contact_id_a'])
      ->addJoin('Contact AS c', 'LEFT', ['c.id', '=', 'r2.contact_id_b'])
      ->addJoin('Relationship AS r3', 'LEFT', ['c.id', '=', 'r3.contact_id_a'])
      ->addJoin('Contact AS d', 'LEFT', ['d.id', '=', 'r3.contact_id_b'])
      ->addWhere('contact_type', '=', 'Individual')
      ->addWhere('b.contact_type', '=', 'Organization');

    $result = $query->execute();

    foreach ($result as $item) {
      $score = 0.0;
      if (isset($item['b.id'])) {
        $score += 1;
      }
      if (isset($item['c.id'])) {
        $score += (1 / 2);
      }
      if (isset($item['d.id'])) {
        $score += (1 / 3);
      }
      if (!isset($network[$item['id']])) {
        $network[$item['id']] = 0;
      }
      $network[$item['id']] += $score;
    }

    arsort($network);
    $network = array_slice($network, 0, 10, true);

    $result = Contact::get()
      ->addSelect('id', 'display_name', 'email_primary.email', 'phone_primary.phone')
      ->addWhere('id', 'IN', array_keys($network))
      ->execute();

    $orderedResults = [];
    foreach (array_keys($network) as $contactId) {
      foreach ($result as $contact) {
        if ($contact['id'] === $contactId) {
          $contact['network_score'] = $network[$contactId];
          $orderedResults[] = $contact;
          break;
        }
      }
    }

    return $orderedResults;
  }

  public static function getFields($checkPermissions = true): BasicGetFieldsAction
  {
    return (new BasicGetFieldsAction(__CLASS__, __FUNCTION__, function () {
      return [];
    }))->setCheckPermissions($checkPermissions);
  }

}
