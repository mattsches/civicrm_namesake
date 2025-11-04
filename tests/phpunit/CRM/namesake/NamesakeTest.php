<?php
/** @noinspection ContractViolationInspection */
/** @noinspection NullPointerExceptionInspection */
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection DevelopmentDependenciesUsageInspection */

/** @noinspection UnusedFunctionResultInspection */

use Civi\Api4\Contact;
use Civi\Api4\Relationship;
use Civi\Api4\RelationshipType;
use Civi\Test;
use Civi\Test\FormTrait;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * This is a generic test class for the extension (implemented with PHPUnit).
 * @group headless
 * @group namesake
 */
class CRM_namesake_NamesakeTest extends TestCase implements HeadlessInterface
{
  use FormTrait;

  /**
   * The setup() method is executed before the test is executed (optional).
   * @noinspection PhpUnhandledExceptionInspection
   */
  public function setUp(): void
  {
    parent::setUp();
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_contact WHERE first_name LIKE "Matthias%"');
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_relationship');
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_relationship_type');
  }

  /**
   * The tearDown() method is executed after the test was executed (optional).
   *
   * This can be used for cleanup.
   */
  public function tearDown(): void
  {
    parent::tearDown();
  }

  /**
   * Simple example test case.
   *
   * Note how the function name begins with the word "test".
   * @noinspection PhpUnhandledExceptionInspection
   */
  public function testNamesake(): void
  {
    $createdContact = Contact::create()
      ->addValue('first_name', 'Matthias')
      ->addValue('last_name', 'Foo')
      ->addValue('contact_type', 'Individual')
      ->execute()->first();
    Contact::create()
      ->addValue('first_name', 'Matthias')
      ->addValue('last_name', 'Bar')
      ->addValue('contact_type', 'Individual')
      ->execute();
    Contact::create()
      ->addValue('first_name', 'Matthias')
      ->addValue('last_name', 'Baz')
      ->addValue('contact_type', 'Individual')
      ->execute();

    $formValues = array_map('strval', $createdContact);
    $formValues['last_name'] = 'Changed Last Name';
    $form = $this->getTestForm(
      'CRM_Contact_Form_Contact',
      $formValues,
      [
        'action' => 'update',
        'cid' => $createdContact['id'],
      ]
    );
    $form->processForm();

    $updatedContact = Contact::get()
      ->addWhere('id', '=', $createdContact['id'])
      ->execute()->first();

    self::assertSame('Matthias (one of 4)', $updatedContact['first_name']);
  }

  public function testNetworkScore(): void
  {
    $orgA = Contact::create()
      ->addValue('organization_name', 'Org AAA')
      ->addValue('contact_type', 'Organization')
      ->execute()->first();
    $orgB = Contact::create()
      ->addValue('organization_name', 'Org BBB')
      ->addValue('contact_type', 'Organization')
      ->execute()->first();
    $orgC = Contact::create()
      ->addValue('organization_name', 'Org CCC')
      ->addValue('contact_type', 'Organization')
      ->execute()->first();
    $relTypeOrg = RelationshipType::create()
      ->addValue('name_a_b', 'PartnerOrg')
      ->addValue('label_a_b', 'PartnerOrg')
      ->addValue('name_b_a', 'PartnerOrg')
      ->addValue('label_b_a', 'PartnerOrg')
      ->addValue('contact_type_a', 'Organization')
      ->addValue('contact_type_b', 'Organization')
      ->addValue('is_active', true)
      ->execute()->first();
    $relTypeMember = RelationshipType::create()
      ->addValue('name_a_b', 'MemberOf')
      ->addValue('label_a_b', 'MemberOf')
      ->addValue('name_b_a', 'MemberOf')
      ->addValue('label_b_a', 'MemberOf')
      ->addValue('contact_type_a', 'Individual')
      ->addValue('contact_type_b', 'Organization')
      ->addValue('is_active', true)
      ->execute()->first();
    Relationship::create()
      ->addValue('contact_id_a', $orgA['id'])
      ->addValue('contact_id_b', $orgB['id'])
      ->addValue('relationship_type_id', $relTypeOrg['id'])
      ->addValue('is_active', true)
      ->execute();
    Relationship::create()
      ->addValue('contact_id_a', $orgB['id'])
      ->addValue('contact_id_b', $orgC['id'])
      ->addValue('relationship_type_id', $relTypeOrg['id'])
      ->addValue('is_active', true)
      ->execute();

    $individuals = [];
    for ($i = 0; $i < 20; $i++) {
      $individuals[$i] = Contact::create()
        ->addValue('first_name', 'Matthias')
        ->addValue('last_name', 'Test-' . $i)
        ->addValue('contact_type', 'Individual')
        ->execute()->first();
      // Contact $i <-> Org A
      Relationship::create()
        ->addValue('contact_id_a', $individuals[$i]['id'])
        ->addValue('contact_id_b', $orgC['id'])
        ->addValue('relationship_type_id', $relTypeMember['id'])
        ->addValue('is_active', true)
        ->execute();
    }

    // Contact 0 <-> Org A
    Relationship::create()
      ->addValue('contact_id_a', $individuals[0]['id'])
      ->addValue('contact_id_b', $orgA['id'])
      ->addValue('relationship_type_id', $relTypeMember['id'])
      ->addValue('is_active', true)
      ->execute();
    // Contact 5 <-> Org B
    Relationship::create()
      ->addValue('contact_id_a', $individuals[5]['id'])
      ->addValue('contact_id_b', $orgB['id'])
      ->addValue('relationship_type_id', $relTypeMember['id'])
      ->addValue('is_active', true)
      ->execute();

    $result = CRM_Namesake_NetworkContacts::findNetwork();

    self::assertCount(10, $result);
    self::assertSame($individuals[0]['id'], $result[0]['id']);
    self::assertSame('2.83', number_format($result[0]['network_score'], 2));
    self::assertSame($individuals[5]['id'], $result[1]['id']);
    self::assertSame('2.50', number_format($result[1]['network_score'], 2));
    self::assertSame($individuals[1]['id'], $result[2]['id']);
    self::assertSame('1.00', number_format($result[2]['network_score'], 2));
  }

  /** @noinspection PhpUnhandledExceptionInspection */
  public function setUpHeadless()
  {
//    return Test::headless()
//      ->installMe(__DIR__)
//      ->apply();
  }
}
