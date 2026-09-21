<?php

declare(strict_types=1);

namespace Drupal\Tests\log\Functional;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Log CRUD.
 */
#[Group('log')]
#[RunTestsInSeparateProcesses]
class LogCRUDTest extends LogTestBase {

  use StringTranslationTrait;

  /**
   * Fields are displayed correctly.
   */
  public function testFieldsVisibility() {
    $this->drupalGet('log/add/default');
    $this->assertSession()->statusCodeEquals(200);
    $assert_session = $this->assertSession();
    $assert_session->fieldExists('name[0][value]');
    $assert_session->fieldExists('timestamp[0][value][date]');
    $assert_session->fieldExists('timestamp[0][value][time]');
    $assert_session->fieldExists('status');
    $assert_session->fieldExists('revision_log_message[0][value]');
    $assert_session->fieldExists('uid[0][target_id]');
    $assert_session->fieldExists('created[0][value][date]');
    $assert_session->fieldExists('created[0][value][time]');
  }

  /**
   * Create Log entity.
   */
  public function testCreateLog() {

    // Get log entity storage.
    $log_storage = \Drupal::entityTypeManager()->getStorage('log');

    $assert_session = $this->assertSession();
    $name = $this->randomMachineName();
    $edit = [
      'name[0][value]' => $name,
    ];
    $this->drupalGet('log/add/default');

    $this->submitForm($edit, 'Save');

    $result = $log_storage
      ->getQuery()
      ->range(0, 1)
      ->accessCheck(TRUE)
      ->execute();
    $log_id = reset($result);
    /** @var \Drupal\log\Entity\LogInterface $log */
    $log = $log_storage->load($log_id);
    $this->assertEquals($log->get('name')->value, $name, 'Log has been saved.');

    $assert_session->pageTextContains("Saved log: $name");
    $assert_session->pageTextContains($name);
  }

  /**
   * Display log entity.
   */
  public function testViewLog() {
    $edit = [
      'name' => $this->randomMachineName(),
      'created' => \Drupal::time()->getRequestTime(),
      'done' => TRUE,
    ];
    $log = $this->createLogEntity($edit);
    $log->save();

    $this->drupalGet($log->toUrl('canonical'));
    $this->assertSession()->statusCodeEquals(200);

    $this->assertSession()->pageTextContains($edit['name']);
    $this->assertSession()->responseContains(\Drupal::service('date.formatter')->format(\Drupal::time()->getRequestTime()));
  }

  /**
   * Edit log entity.
   */
  public function testEditLog() {
    $log = $this->createLogEntity();
    $log->save();

    $edit = [
      'name[0][value]' => $this->randomMachineName(),
    ];
    $this->drupalGet($log->toUrl('edit-form'));
    $this->submitForm($edit, 'Save');

    $this->assertSession()->pageTextContains($edit['name[0][value]']);
  }

  /**
   * Delete log entity.
   */
  public function testDeleteLog() {

    // Get log entity storage.
    $log_storage = \Drupal::entityTypeManager()->getStorage('log');

    $log = $this->createLogEntity();
    $log->save();

    $label = $log->getName();
    $log_id = $log->id();
    $this->drupalGet($log->toUrl('delete-form'));

    $this->submitForm([], 'Delete');
    $this->assertSession()->responseContains($this->t('The @entity-type %label has been deleted.', [
      '@entity-type' => $log->getEntityType()->getSingularLabel(),
      '%label' => $label,
    ]));
    $this->assertNull($log_storage->load($log_id));
  }

}
