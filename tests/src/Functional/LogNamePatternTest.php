<?php

declare(strict_types=1);

namespace Drupal\Tests\log\Functional;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Log name pattern.
 */
#[Group('log')]
#[RunTestsInSeparateProcesses]
class LogNamePatternTest extends LogTestBase {

  use StringTranslationTrait;

  /**
   * Tests creating a log entity without name.
   */
  public function testCreateLogWithoutName() {

    // Get log entity storage.
    $log_storage = \Drupal::entityTypeManager()->getStorage('log');

    $edit = [
      'status' => 'done',
    ];
    $this->drupalGet('log/add/name_pattern');
    $this->submitForm($edit, 'Save');

    $result = $log_storage
      ->getQuery()
      ->range(0, 1)
      ->accessCheck(TRUE)
      ->execute();
    $log_id = reset($result);
    $log = $log_storage->load($log_id);
    $this->assertEquals($log->label(), $log_id . ' done', 'Log name is the pattern and not the name.');

    $this->drupalGet($log->toUrl('canonical'));
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains($log_id);
  }

  /**
   * Tests creating a log entity with name.
   */
  public function testCreateLogWithName() {

    // Get log entity storage.
    $log_storage = \Drupal::entityTypeManager()->getStorage('log');

    $name = $this->randomMachineName();
    $edit = [
      'name[0][value]' => $name,
    ];
    $this->drupalGet('log/add/name_pattern');

    $this->submitForm($edit, 'Save');

    $result = $log_storage
      ->getQuery()
      ->range(0, 1)
      ->accessCheck(TRUE)
      ->execute();
    $log_id = reset($result);
    /** @var \Drupal\log\Entity\LogInterface $log */
    $log = $log_storage->load($log_id);
    $this->assertEquals($log->get('name')->value, $name, 'Log name is the pattern and not the name.');

    $this->drupalGet($log->toUrl('canonical'));
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains($name);
  }

  /**
   * Edit log entity.
   */
  public function testEditLog() {
    $log = $this->createLogEntity(['type' => 'name_pattern']);
    $log->save();

    // Test that a manually set name does not get overwritten.
    $edit = [
      'name[0][value]' => $this->randomMachineName(),
    ];
    $this->drupalGet($log->toUrl('edit-form'));
    $this->submitForm($edit, 'Save');
    $this->assertSession()->pageTextContains($edit['name[0][value]']);

    // Test that clearing the name forces it to be auto-generated.
    $edit = [
      'name[0][value]' => '',
      'status' => 'pending',
    ];
    $this->drupalGet($log->toUrl('edit-form'));
    $this->submitForm($edit, 'Save');
    $this->assertSession()->pageTextContains($log->id() . ' pending');

    // Test that updating a log with an auto-generated name automatically
    // updates the name.
    $edit = [
      'status' => 'done',
    ];
    $this->drupalGet($log->toUrl('edit-form'));
    $this->submitForm($edit, 'Save');
    $this->assertSession()->pageTextContains($log->id() . ' done');
  }

}
