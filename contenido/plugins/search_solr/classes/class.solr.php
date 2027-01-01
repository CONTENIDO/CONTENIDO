<?php

/**
 *
 * @package    Plugin
 * @subpackage SearchSolr
 * @author     Marcus Gnaß <marcus.gnass@4fb.de>
 * @copyright  four for business AG
 * @link       https://www.4fb.de
 */

// assert CONTENIDO framework
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Helper class for this plugin.
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
class Solr
{
    /**
     * Name of this plugin
     */
    private static string $name = 'search_solr';

    /**
     * @throws cInvalidArgumentException
     */
    public static function log(mixed $whatever, ?string $file = null, ?int $line = null): void
    {
        static $start = 0;
        if (0 == $start) {
            $start = microtime(true);
        }
        $delta = microtime(true) - $start;

        // create name of logfile
        $cfg = cRegistry::getConfig();
        $filename = $cfg['path']['contenido_logs'] . $cfg['log_file_names']['error_log'];

        // extend message with optional prefix
        $prefix = number_format($delta * 1000) . 'ms: ';
        if (null !== $file) {
            $prefix .= $file;
            if (null !== $line) {
                $prefix .= ':' . $line;
            }
            $prefix .= ' ';
        }

        // log message
        $log = new cLog(cLogWriter::factory('file', [
            'destination' => $filename
        ]));
        $log->info($prefix . $whatever);
    }

    /**
     * @throws cInvalidArgumentException
     */
    public static function logException(Exception $e): void
    {
        $cfg = cRegistry::getConfig();

        $log = new cLog(cLogWriter::factory('file', [
            'destination' => $cfg['path']['contenido_logs'] . $cfg['log_file_names']['error_log']
        ]));

        $log->err($e->getMessage());
        $log->err($e->getTraceAsString());
    }

    /**
     * Return the plugin name.
     */
    public static function getName(): string
    {
        return self::$name;
    }

    /**
     * Return path to this plugins' folder.
     */
    public static function getPath(): string
    {
        $cfg = cRegistry::getConfig();

        $path = cRegistry::getBackendPath() . $cfg['path']['plugins'];
        $path .= self::$name . '/';

        return $path;
    }

    /**
     * Return URL to this plugins' folder.
     */
    public static function getUrl(): string
    {
        $cfg = cRegistry::getConfig();

        $path = cRegistry::getBackendUrl() . $cfg['path']['plugins'];
        $path .= self::$name . '/';

        return $path;
    }

    public static function i18n(string $key): string
    {
        try {
            return i18n($key, self::$name);
        } catch (cException $e) {
            error_log(sprintf(
                'Plugin "%s" translation error: %s. Key: %s', self::$name, $e->getMessage(), $key)
            );
            return $key;
        }
    }

    /**
     * Returns array of options used to create a SolClient object.
     *
     * The option values are read from system or client settings.
     * Required settings are solr/hostname, solr/port, solr/path.
     *
     * @throws cDbException|cException
     */
    public static function getClientOptions(int $clientId, int $languageId): array
    {
        $options = [];

        // Boolean value indicating whether to connect in secure mode.
        $options['secure'] = (bool)cEffectiveSetting::get('solr', 'secure');

        // Required. The hostname for the Solr server.
        $options['hostname'] = cEffectiveSetting::get('solr', 'hostname');

        // Required. The port number.
        $options['port'] = cEffectiveSetting::get('solr', 'port');

        // Required. The path to solr.
        $options['path'] = cEffectiveSetting::get('solr', 'path');

        // The name of the response writer e.g. xml, phpnative.
        $options['wt'] = cEffectiveSetting::get('solr', 'wt');

        // Required. The username used for HTTP Authentication, if any.
        $options['login'] = cEffectiveSetting::get('solr', 'login');

        // Required. The HTTP Authentication password.
        $options['password'] = cEffectiveSetting::get('solr', 'password');

        // The hostname for the proxy server, if any.
        $options['proxy_host'] = cEffectiveSetting::get('solr', 'proxy_host');

        // The proxy port.
        $options['proxy_port'] = cEffectiveSetting::get('solr', 'proxy_port');

        // The proxy username.
        $options['proxy_login'] = cEffectiveSetting::get('solr', 'proxy_login');

        // The proxy password.
        $options['proxy_password'] = cEffectiveSetting::get('solr', 'proxy_password');

        // This is maximum time in seconds allowed for the http data transfer
        // operation. Default is 30 seconds.
        $options['timeout'] = cEffectiveSetting::get('solr', 'timeout');

        // File name to a PEM-formatted file containing the private key +
        // private certificate (concatenated in that order).
        // Please note that if the ssl_cert file only contains the private
        // certificate, you have to specify a separate ssl_key file.
        $options['ssl_cert'] = cEffectiveSetting::get('solr', 'ssl_cert');

        // File name to a PEM-formatted private key file only.
        $options['ssl_key'] = cEffectiveSetting::get('solr', 'ssl_key');

        // Password for private key.
        // The ssl_keypassword option is required if the ssl_cert or ssl_key
        // options are set.
        $options['ssl_keypassword'] = cEffectiveSetting::get('solr', 'ssl_keypassword');

        // Name of file holding one or more CA certificates to verify peer with.
        $options['ssl_cainfo'] = cEffectiveSetting::get('solr', 'ssl_cainfo');

        // Name of directory holding multiple CA certificates to verify peer with.
        $options['ssl_capath'] = cEffectiveSetting::get('solr', 'ssl_capath');

        // remove unset options (TODO could be done via array_filter too)
        foreach ($options as $key => $value) {
            if (0 == cString::getStringLength(trim($value))) {
                unset($options[$key]);
            }
        }

        return $options;
    }

    /**
     * Check if required options exist.
     * Required settings are solr/hostname, solr/port, solr/path.
     *
     * @throws SolrWarning when required options don't exist
     */
    public static function validateClientOptions(array $options): void
    {
        $valid = array_key_exists('hostname', $options)
            && array_key_exists('port', $options)
            && array_key_exists('path', $options);

        // login & password are optional!
        // $valid &= array_key_exists('login', $options);
        // $valid &= array_key_exists('password', $options);

        if (!$valid) {
            throw new SolrWarning(Solr::i18n('WARNING_INVALID_CLIENT_OPTIONS'));
        }
    }

    /**
     * @param bool $showTrace if trace should be displayed too
     */
    public static function displayException(Exception $e, bool $showTrace = false): void
    {
        header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error', true, 500);

        $html = '<div class="ui-widget">';
        $html .= '<div class="ui-state-error ui-corner-all">';
        $html .= '<p><span class="ui-icon ui-icon-alert"></span> ';
        $html .= htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html .= '</p>';

        if ($showTrace) {
            $html .= '<pre style="overflow: auto">';
            $html .= htmlspecialchars($e->getTraceAsString(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= '</pre>';
        }

        $html .= '</div></div>';

        echo $html;
    }

    /**
     * Creates a notification widget in order to display an exception message in backend.
     */
    public static function notifyException(Exception $e): string
    {
        $cGuiNotification = new cGuiNotification();
        $level = cGuiNotification::LEVEL_ERROR;
        $message = $e->getMessage();

        return $cGuiNotification->returnNotification($level, $message);
    }

    /**
     * See {@see Solr::createArticleDataEntry()}
     */
    public static function createArticleDataEntryFromDb(cDb $db): array
    {
        return self::createArticleDataEntry(
            cSecurity::toInteger($db->f('idclient')),
            cSecurity::toInteger($db->f('idlang')),
            cSecurity::toInteger($db->f('idcat')),
            cSecurity::toInteger($db->f('idcatlang')),
            cSecurity::toInteger($db->f('idart')),
            cSecurity::toInteger($db->f('idartlang')),
        );
    }

    /**
     * @return array{
     *     idclient: int,
     *     idlang: int,
     *     idcat: int,
     *     idcatlang: int,
     *     idart: int,
     *     idartlang: int,
     * }
     */
    public static function createArticleDataEntry(
        int $clientId,
        int $languageId,
        int $categoryId,
        int $categoryLanguageId,
        int $articleId,
        int $articleLanguageId,
    ): array
    {
        return [
            'idclient' => $clientId,
            'idlang' => $languageId,
            'idcat' => $categoryId,
            'idcatlang' => $categoryLanguageId,
            'idart' => $articleId,
            'idartlang' => $articleLanguageId,
        ];
    }
}
