<?php

/**
 * This file contains the CONTENIDO services initialization registration class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Bootstrap
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */
class cBootstrapFrameworkServices
{
    /**
     * Bootstraps the CONTENIDO framework and initializes the global variables sess, auth and perm.
     *
     * @param array $features Array with class name definitions
     */
    public static function initialize(array $features, ?array $cfg = null): void
    {
        $cfg = $cfg ?? cRegistry::getConfig();

        $featureClasses = [
            'sess' => null,
            'auth' => null,
            'perm' => null,
        ];

        foreach (array_keys($featureClasses) as $feature) {
            if (isset($cfg['bootstrap'][$feature]) && class_exists($cfg['bootstrap'][$feature])) {
                $featureClasses[$feature] = $cfg['bootstrap'][$feature];
            } elseif (isset($features[$feature]) && class_exists($features[$feature])) {
                $featureClasses[$feature] = $features[$feature];
            }
        }

        $sessClass = $featureClasses['sess'];
        $authClass = $featureClasses['auth'];
        $permClass = $featureClasses['perm'];

        if (isset($sessClass)) {
            global $sess;
            if (!$sess instanceof cSession) {
                /** @var cSession $sess */
                $sess = new $sessClass();
                $sess->start();
            }
        }

        if (isset($authClass)) {
            global $auth;
            if (!$auth instanceof cAuth) {
                /** @var cAuth $auth */
                $auth = new $authClass();
            }
            $auth->start();
        }

        if (isset($permClass)) {
            global $perm;
            if (!$perm instanceof cPermission) {
                /** @var cPermission $perm */
                $perm = new $permClass();
            }
        }
    }
}
