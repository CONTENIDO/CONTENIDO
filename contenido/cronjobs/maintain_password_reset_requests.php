<?php

/**
 * This file contains the cronjob to delete old password reset requests from users.
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Thomas Stauer
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

require_once __DIR__ . '/index.php';

$cronjobRunner = new cCronjobRunner();

$cronjobRunner->run(function () {
    // Do the maintenance for all user password requests,
    // clear the password requests table of old entries.
    $passwordRequestCol = new cApiUserPasswordRequestCollection();
    $numDeleted = $passwordRequestCol->deleteExpired();
});
