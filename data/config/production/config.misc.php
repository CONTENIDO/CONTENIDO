<?php

/**
 * This file contains the miscellaneous configuration variables.
 *
 * @package    Core
 * @subpackage Backend_ConfigFile
 * @author     Holger Librenz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

global $cfg;

/* IMPORTANT! Put your modifications into the file 'config.local.php'
   to prevent that your changes are overwritten during a system update. */


/* Misc settings
 * -----------------------------------------------------------------------------
 * Actually no variables, but important settings.
 */

// (string) Current CONTENIDO Version. You shouldn't change this value unless
//          you know what you are doing.
$cfg['version'] = CON_VERSION;

// (int) Backend timeout
$cfg['backend']['timeout'] = 60;

// (int) Frontend timeout
$cfg['frontend']['timeout'] = 15;

// @since CONTENIDO 4.10.2
// (string|null) Default backend language (locale). If not set, the preferred language of the client (browser) will be used.
//               See also `$cfg['login_languages']`. Example: 'de_DE', 'en_US'.
$cfg['backend']['default_belang'] = null;

// (bool) Enforce HTTPS for cookies
// @deprecated [2025-08-03] Since CONTENIDO 4.10.2, configure `$cfg['backend_session']['cookie_secure']` and `$cfg['frontend_session']['cookie_secure']` instead
$cfg['secure'] = false;

// @since CONTENIDO 4.10.2
// (array) Backend session cookie configuration
$cfg['backend']['session'] = [
    // (int) Cookie lifetime in seconds (0 = session cookie expires when the browser is closed)
    'cookie_expires' => 0,
    // (string|null) Path on the domain, will be detected automatically if not set
    'cookie_path' => null,
    // (string|null) Cookie domain, leading dot for compatibility or use subdomain, e.g. `.contenido.org'. Cookie will bound to the host name if not set.
    'cookie_domain' => null,
    // (bool) Enforce HTTPS for cookies. Flag to send cookie only over secure connections
    'cookie_secure' => false,
    // (bool) Flag to send the httponly flag when setting the session cookie
    'cookie_httponly' => false,
    // (string|null) SameSite option ('None', 'Lax' or 'Strict')
    'cookie_samesite' => null,
];

// @since CONTENIDO 4.10.2
// (array) Frontend session cookie configuration.
//         Takeover also any defined frontend cookie settings `$cfg['cookie']` from cms/data/config/{environment}}/config.local.php.
$cfg['frontend']['session'] = [
    // (int) Cookie lifetime in seconds (0 = session cookie expires when the browser is closed)
    'cookie_expires' => $cfg['cookie']['expires'] ?? 0,
    // (string|null) Path on the domain, will be detected automatically if not set
    'cookie_path' => $cfg['cookie']['path'] ?? null,
    // (string|null) Cookie domain, leading dot for compatibility or use subdomain, e.g. `.contenido.org'. Cookie will bound to the host name if not set.
    'cookie_domain' => $cfg['cookie']['domain'] ?? null,
    // (bool) Enforce HTTPS for cookies. Flag to send cookie only over secure connections
    'cookie_secure' => $cfg['cookie']['secure'] ?? false,
    // (bool) Flag to send the httponly flag when setting the session cookie
    'cookie_httponly' => $cfg['cookie']['httponly'] ?? false,
    // (string|null) SameSite option ('None', 'Lax' or 'Strict')
    'cookie_samesite' =>  $cfg['cookie']['samesite'] ?? null,
];

// @since CONTENIDO 4.10.2
// (array) Associative list of log file names being used by CONTENIDO
$cfg['log_file_names'] = [
    'contenido_log' => 'contenido.txt',
    'cronjob_runner_log' => 'cronjob_runner.txt',
    'db_statements_log' => 'db_statements.txt',
    'debug_log' => 'debug.txt',
    'deprecated_log' => 'deprecated.txt',
    'error_log' => 'errorlog.txt',
    'exception_log' => 'exception.txt',
    'security_log' => 'security.txt',
    'setup_log' => 'setuplog.txt',
];

// (bool) Use Pseudo-Cron?
$cfg['use_pseudocron'] = true;

// (bool) Whether all cExceptions should be logged. If disabled most exceptions will not be logged.
$cfg['debug']['log_exceptions'] = false;

// (bool) Whether all cErrorExceptions should be logged. If disabled exceptions of type error will not be logged.
$cfg['debug']['log_error_exceptions'] = true;

// (bool) Flag to log cronjob runner actions (info, error, exception), see `cCronjobRunner`
$cfg['debug']['log_cronjob_runner_actions'] = false;

// (bool) If you want to measure function timing set this to true
$cfg['debug']['functiontiming'] = false;

// (bool) If you want to measure backend page rendering times, set this to true
$cfg['debug']['rendering'] = false;

// (bool) To output the code when editing and browsing the frontend, set this to true
$cfg['debug']['codeoutput'] = false;

// (bool) To output the code when editing in article editor, set this to true
$cfg['debug']['article_editor_codeoutput'] = false;

// (bool) To output the module codes in article template configuration, set this to true
$cfg['debug']['article_template_configuration_codeoutput'] = false;

// (bool) Whether the chain system should be disabled.
$cfg['debug']['disable_chains'] = false;

// (bool) Whether the plugin system should be disabled. If disabled, plugins are neither scanned nor included.
$cfg['debug']['disable_plugins'] = false;

// (bool) Whether deprecations should be logged. If disabled, there are no information on usage of outdated code.
$cfg['debug']['log_deprecations'] = true;

// (bool) Whether stack traces should be logged. If disabled, the stack trace is not logged with the corresponding entry in log file.
$cfg['debug']['log_stacktraces'] = true;

// (bool) Whether SAPI details (request uri with get parameter or cli script with arguments) should be logged. If disabled, the request details is not logged with the corresponding entry in log file.
$cfg['debug']['log_sapi_details'] = true;

// (bool) Whether frontend details (client id, language, id, article id, module id, container id, etc,) should be logged. If enabled, the size of logged data my increase, use it with care.
$cfg['debug']['log_frontend_details'] = false;

// (bool) If true, use the field 'urlname' for resolving. 'name' otherwise
$cfg['urlpathresolve'] = false;

// (bool) If enabled, CONTENIDO will register a globar error handler.
$cfg['register_global_error_handler'] = false;

// (bool) If enabled, CONTENIDO will register a shutdown handler.
$cfg['register_shutdown_handler'] = false;

// (array) The available charsets
$cfg['AvailableCharsets'] = [
    'iso-8859-1',
    'iso-8859-2',
    'iso-8859-3',
    'iso-8859-4',
    'iso-8859-5',
    'iso-8859-6',
    'iso-8859-7',
    'iso-8859-8',
    'iso-8859-8-i',
    'iso-8859-9',
    'iso-8859-10',
    'iso-8859-11',
    'iso-8859-12',
    'iso-8859-13',
    'iso-8859-14',
    'iso-8859-15',
    'iso-8859-16',
    'windows-1250',
    'windows-1251',
    'windows-1252',
    'windows-1253',
    'windows-1254',
    'windows-1255',
    'windows-1256',
    'windows-1257',
    'windows-1258',
    'koi8-r',
    'big5',
    'gb2312',
    'utf-8',
    'utf-7',
    'x-user-defined',
    'euc-jp',
    'ks_c_5601-1987',
    'tis-620',
    'SHIFT_JIS',
];

// (bool) Flag to use native i18n.
//        Note: Enabling this could create unwanted side effects, because of
//        native gettext() behavior.
$cfg['native_i18n'] = false;

// (bool) Help system, currently not used
$cfg['help'] = false;

// (string) Configure page if CONTENIDO is unable to run (e.g. no database connection)
//          It is wise to create a maintenance HTML page for redirection, so you won't
//          confuse your customers.
//          Note: The URL should be absolute with https:// in front of it.
$cfg['contenido']['errorpage'] = '';

// (string) Configure an email address to alert when CONTENIDO is unable to run
$cfg['contenido']['notifyonerror'] = '';

// (int) Configure how often the notification email is sent, in minutes
$cfg['contenido']['notifyinterval'] = 20;

// (int) octal value (with a leading zero!) for use in chmod
$cfg['default_perms']['directory'] = 0775;

// (int) octal value (with a leading zero!) for use in chmod
$cfg['default_perms']['file'] = 0664;

// (bool) Use heap table to accelerate statistics (off by default)
$cfg['statistics_heap_table'] = false;


/*
 * PHP settings
 * -----------------------------------------------------------------------------
 * Configuration of different PHP settings. It is possible to configure each
 * available PHP setting, which can be set by ini_set() method.
 * All defined settings will be applied in contenido/includes/startup.php
 */

// (bool) Display PHP errors
$cfg['php_settings']['display_errors'] = false;

// (bool) Display PHP startup errors
$cfg['php_settings']['display_startup_errors'] = false;

// (bool) Enable logging of PHP errors
$cfg['php_settings']['log_errors'] = true;

// (string) Path to log file
$cfg['php_settings']['error_log'] = $cfg['path']['contenido_logs'] . $cfg['log_file_names']['error_log'];

// (string) valid PHP timezone https://php.net/manual/en/timezones.php
$cfg['php_settings']['date.timezone'] = '';

// (string) valid PHP default charset
$cfg['php_settings']['default_charset'] = 'UTF-8';

// (int) PHP error reporting setting
if (version_compare(PHP_VERSION, '8.4', '>=')) {
    // @phpVersion >= PHP 8.4
    $cfg['php_error_reporting'] = E_ALL & ~E_NOTICE;
} else {
    // @phpVersion < PHP 8.4
    $cfg['php_error_reporting'] = E_ALL & ~(E_STRICT | E_NOTICE);
}


/* Global cache control flag
 * -----------------------------------------------------------------------------
 * This flag is for globally activating the caching feature in all frontends.
 * NOTE: You can control the caching behaviour of each client by configuring it
 * separately in its specific configuration file located in cms/data/config/{environment}/concache.php.
 *
 * So, if you want to enable frontend caching, set $cfg['cache']['disable'] to false and configure
 * the rest in cms/data/config/{environment}/concache.php!
 */

// (bool) Enable/disable caching
$cfg['cache']['disable'] = true;


/* GenericDB settings
 * -----------------------------------------------------------------------------
 */

// (string) The GenericDB driver to use, at the moment only 'mysql' is supported
$cfg['sql']['gdb_driver'] = 'mysql';

// (int) Number of GenericDB items per table to cache
$cfg['sql']['cache']['max_items_to_cache'] = 10;

// (bool) Enable GenericDB item cache
$cfg['sql']['cache']['enable'] = true;

// (bool) Enable mode to select all fields in GenericDB item collections.
$cfg['sql']['select_all_mode'] = true;

// (string[]) List of filter functions expecting values of type string. This
//            will be used by `Item` to call them only for values of type string.
//            If you use other functions for filtering strings, add them to this
//            configuration.
$cfg['sql']['string_filter_functions'] = [
    'addslashes',
    'htmldecode',
    'htmlencode',
    'htmlspecialchars',
    'stripslashes',
];


/* UriBuilder settings
 * -----------------------------------------------------------------------------
 * Configuration of UriBuilder to use.
 *
 * Example setting for UriBuilder 'front_content' (generates URLs like '/cms/front_content.php?idcat=2&lang=1'):
 * $cfg['url_builder']['name']   = 'front_content';
 * $cfg['url_builder']['config'] = [];
 *
 * Example setting for UriBuilder 'custom_path' (generates URLs like '/cms/Was-ist-Contenido/rocknroll,a,2.4fb'):
 * $cfg['url_builder']['name']   = 'custom_path';
 * $cfg['url_builder']['config'] = ['prefix' => 'rocknroll', 'suffix' => '.4fb', 'separator' => ','];
 *
 * See also https://forum.contenido.org/viewtopic.php?f=64&t=23280
 */

// (string)  Name of UriBuilder to use.
//           Feasible values are 'front_content', 'custom', 'custom_path' or a user defined name.
//           Check out cUriBuilderFactory::getUriBuilder() in
//           contenido/classes/uri/class.uriBuilder.factory.php for more details
//           about this setting.
$cfg['url_builder']['name']   = 'front_content';

// (array)  Default UriBuilder configuration.
//          An associative configuration array which will be passed to the UriBuilder instance.
//          Values depend on used UriBuilder.
$cfg['url_builder']['config'] = [];


/* Password Settings
 * -----------------------------------------------------------------------------
 * For more comments please look in class.user.php file
 */

// (bool) Enable or disable checking password
$cfg['password']['check_password_mask'] = true;

// (int) Minimum length of password (num characters). Default is 6.
$cfg['password']['min_length'] = 6;

// (int) If set to a value greater than 0 so many lower and upper case character
//       must appear in the password.
//       (e.g.: if set to 2, 2 upper and 2 lower case characters must appear)
$cfg['password']['mixed_case_mandatory'] = 0;

// (int) If 'symbols_mandatory' set to a value greater than 0, at least so many
//       symbols has to appear in given password.
$cfg['password']['symbols_mandatory'] = 0;

// (int) If set to a value greater than 0, at least $cfg['password']['numbers_mandatory']
//       numbers must be in password
$cfg['password']['numbers_mandatory'] = 2;


/* Content Type Settings
 * -----------------------------------------------------------------------------
 */

// (array) Define here all content types which includes special module translations
//         (dont forget the prefix 'CMS_'!)
$cfg['translatable_content_types'] = ['CMS_TEASER', 'CMS_FILELIST'];

// (array) Content type CMS_LINKEDIT settings
$cfg['content_types']['CMS_LINKEDIT'] = [
    'document_filetypes' => ['pdf', 'doc', 'ppt', 'xls', 'rtf', 'dot', 'docx', 'xlsx', 'pptx'],
    'image_filetypes'    => ['png', 'gif', 'tif', 'jpg', 'jpeg', 'psd', 'pdd', 'iff', 'bmp',
                            'rle', 'eps', 'fpx', 'pcx', 'jpe', 'pct', 'pic', 'pxr', 'tga'],
    'archive_filetypes'  => ['zip', 'arj', 'lha', 'lhx', 'tar', 'tgz', 'rar', 'gz'],
    'media_filetypes'    => ['mp3', 'mp2', 'avi', 'mpg', 'mpeg', 'mid', 'wav', 'mov', 'wmv'],
];


/* DBFS (Database file system) Settings
 * -----------------------------------------------------------------------------
 */

// (array) List of mimetypes where the output of the Content-Disposition header
//         should be skipped
$cfg['dbfs']['skip_content_disposition_header_for_mimetypes'] = ['application/x-shockwave-flash'];


/* Properties settings
 * -----------------------------------------------------------------------------
 * Here you can configure the behavior of properties (user, group, system and
 * general properties).
 * Enabling caching for a specific properties will preload all related entries
 * which enhances the performance during application lifecycle.
 */

// (bool) Enable caching of user properties
$cfg['properties']['user_prop']['enable_cache'] = true;

// (bool) Enable caching of group properties
$cfg['properties']['group_prop']['enable_cache'] = true;

// (int) Max groups to cache. Is helpful if a user is in several groups. It's
//       recommended to have a lower number, e.g. 3
$cfg['properties']['group_prop']['max_groups'] = 3;

// (bool) Enable caching of system properties
$cfg['properties']['system_prop']['enable_cache'] = true;

// (bool) Enable caching of general properties (for current client)
$cfg['properties']['properties']['enable_cache'] = true;

// (array) Configuration of itemtypes and itemids which should be cached.
//         Itemids are represented with wild-cards and will be replaced as follows:
//         - %client% against current client id
//         - %lang% against current language id
$cfg['properties']['properties']['itemtypes'] = [
    'clientsetting' => '%client%',
    'idclientslang' => '%lang%',
    'idlang'        => '%lang%',
];


/* Validators settings
 * -----------------------------------------------------------------------------
 * Configuration of CONTENIDO validators.
 * Each validator can be configured through CONTENIDO $cfg configuration variable.
 */

// E-Mail validator settings
// (array) Optional, list of top level domains to disallow
//         Validation of E-Mail addresses having configured top level domains will fail!
$cfg['validator']['email']['disallow_tld'] = ['.test', '.example', '.invalid', '.localhost'];

// (array) Optional, list of hosts to disallow
//         Validation of E-Mail addresses having configured hosts will fail!
$cfg['validator']['email']['disallow_host'] = ['example.com', 'example.org', 'example.net'];

// (bool) Optional, flag to check DNS records for MX type
$cfg['validator']['email']['mx_check'] = false;


/* Images settings
 * -----------------------------------------------------------------------------
 */

// (bool) Flag to use ImageMagick, if available.
//        If disabled, the image functions will try to use PHP GD library.
$cfg['images']['image_magick']['use'] = true;

// (string) Optional, path to ImageMagick binary directory, with ending slash
//          e.g. C:/Program Files/ImageMagick/
//          IMPORTANT: use slashes - not backslashes!
// NOTE: You should set this on a Windows os, otherwise the system could execute
//       the "convert.exe" from system32 folder. This executable does not belong
//       to ImageMagick.
$cfg['images']['image_magick']['path'] = '';

// (string) Optional, the command to convert images.
// NOTE: Up to ImageMagick 6 the command 'convert' was used to convert images,
//       this has been replaced with the command 'magick' as of ImageMagick 7,
//       which is the new primary command for all jobs.
//       - Use 'magick' for ImageMagick >= 7
//       - Use 'convert' for ImageMagick <= 6
$cfg['images']['image_magick']['command'] = 'convert';

// (int) configuration of the compression rate used by the cApiImgScale functions.
//       For JPEG/JPG compression the value will be used as it is. For PNG compression
//       the value will be converted to PNG compression level (0 - 9).
//       | Compression Rate  | PNG compression level |
//       |-------------------|-----------------------|
//       | 100 - 95          | 0                     |
//       | 94 - 84           | 1                     |
//       | 83 - 73           | 2                     |
//       | 72 - 62           | 3                     |
//       | 61 - 51           | 4                     |
//       | 50 - 39           | 5                     |
//       | 38 - 28           | 6                     |
//       | 27 - 17           | 7                     |
//       | 16 - 6            | 8                     |
//       | 5 - 0             | 9                     |
$cfg['images']['image_quality']['compression_rate'] = 75;


/* Code generator settings
 * -----------------------------------------------------------------------------
 */

// (string) Name of code generator to use (e.g. 'Standard' to use class cCodeGeneratorStandard)
$cfg['code_generator']['name'] = 'Standard';

// (bool) Flag to strip white spaces and comments in module codes during code generation
$cfg['code_generator']['strip_white_spaces'] = true;


/* Inuse settings
 * -----------------------------------------------------------------------------
 */

// (int) Livetime in seconds
$cfg['inuse']['lifetime'] = 3600;


/* Backend template settings
 * -----------------------------------------------------------------------------
 */

// (array)  List of default link tags for CSS files to render in backend pages
//          The wildcard {basePath} will be replaced dynamically
$cfg['backend_template']['css_files'] = [
    '{basePath}styles/normalize.css',
    '{basePath}styles/jquery/jquery-ui.css',
    '{basePath}styles/contenido.css',
    '{basePath}styles/jquery/plugins/atooltip.css',
];

// (array)  List of default script tags for JS files to render in backend pages
//          The wildcard {basePath} will be replaced dynamically
//          The item '_CONFIG_' is a marker to inject the configuration at this place!
$cfg['backend_template']['js_files'] = [
    '{basePath}scripts/jquery/jquery.js',
    '{basePath}scripts/jquery/jquery-ui.js',
    '{basePath}scripts/contenido.js',
    '{basePath}scripts/general.js',
    '_CONFIG_',
    '{basePath}scripts/startup.js',
    '{basePath}scripts/jquery/plugins/atooltip.jquery.js',
];


/* Client template settings
 * -----------------------------------------------------------------------------
 */

// (CSV) allowed extensions of template files in the client template folder
// only files with these extensions will be shown in "Style | Module templates"
$cfg['client_template']['allowed_extensions'] = 'html,tpl';

// (string) default extensions of template files in the client template folder
// if no extension is defined for new files this default will be assumed
$cfg['client_template']['default_extension'] = 'html';


/* System log display settings
 * -----------------------------------------------------------------------------
 */

// Number of lines
$cfg['system_log']['number_of_lines'] = 100;

// Allowed log file names
$cfg['system_log']['allowed_filenames'] = array_values($cfg['log_file_names']);

// Default memory limit in bytes in case of not determining it via the PHP setting memory_limit
$cfg['system_log']['default_memory_limit'] = 67108864; // 67108864 = 64 MB

/* Search index settings
 * -----------------------------------------------------------------------------
 */

// Excluded content types
$cfg['search_index']['excluded_content_types'] = [
    'linktarget',
    'link',
    'img',
    'date',
    'teaser',
    'filelist',
    'imgeditor',
    'linkeditor',
];

/* WYSIWYG editor classes
 * -----------------------------------------------------------------------------
 */

/* The name of WYSIWYG editor classes */
$cfg['wysiwyg']['tinymce3_editorclass'] = 'cTinyMCEEditor';
$cfg['wysiwyg']['tinymce4_editorclass'] = 'cTinyMCE4Editor';
