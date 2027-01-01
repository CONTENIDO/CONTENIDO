<?php

/**
 * This file contains the Workflow helper class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Plugin
 * @subpackage Workflow
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

class WorkflowHelper
{
    public static function makeMaxTime(int $startTime, int $timeLimit, string $timeUnit): int
    {
        return match ($timeUnit) {
            'Seconds' => $startTime + $timeLimit,
            'Minutes' => $startTime + ($timeLimit * 60),
            'Hours' => $startTime + ($timeLimit * 3600),
            'Days' => $startTime + ($timeLimit * 86400),
            'Weeks' => $startTime + ($timeLimit * 604800),
            'Months' => $startTime + ($timeLimit * 2678400),
            'Years' => $startTime + ($timeLimit * 31536000),
            default => $startTime + $timeLimit,
        };
    }

}
