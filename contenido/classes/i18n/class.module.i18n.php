<?php

/**
 * This file contains the module I18N class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage I18N
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Module internationalization (i18n) class.
 *
 * @package    Core
 * @subpackage I18N
 */
class cModuleI18n
{
    private static ?cModuleI18n $instance = null;

    /** @var cModuleFileTranslation[] Cache of module file translations */
    private array $moduleFileTranslations = [];

    private function __construct()
    {
        // dont works by setup/upgrade
        cInclude('classes', 'contenido/class.module.php');
        cInclude('classes', 'module/class.module.filetranslation.php');
    }

    /**
     * Returns the instance of this class.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Module translation function.
     * If a translation is missing, its key will be returned.
     * If the setting debug/module_translation_message is set to true, which is the default,
     * it then will be prefixed by 'Module translation not found: '.
     *
     * This function is variadic to support formatted strings like %s.
     * e.g. echo mi18n("May the %s be with %s.", 'force', 'you');
     * will return: "May the force be with you."
     *
     * @param string $key the string to translate
     * @param mixed ...$params Additional parameters
     * @return string the translated string
     */
    public function translate(string $key, ...$params): string
    {
        $key = trim($key);

        // Skip empty keys
        if (empty($key)) {
            return 'No module translation ID specified.';
        }

        // Get all translations of current module
        $moduleFileTranslations = $this->getModuleFileTranslation(cRegistry::getCurrentModuleId());
        if (!$moduleFileTranslations) {
            return 'Module translation fail.';
        }

        $translations = $moduleFileTranslations->getLangArray();
        $translation = $translations[$key] ?? '';

        // consider key as untranslated if translation is empty
        // Don't trim translation, so that a string can be translated as ' '!
        // Show message only if module_translation_message mode is turn on
        if (empty($translation)) {
            // Get module_translation_message setting value
            $moduleTranslationMessage = getEffectiveSetting('debug', 'module_translation_message', 'true');
            $moduleTranslationMessage = $moduleTranslationMessage === 'true';
            $translation = $moduleTranslationMessage ? 'Module translation not found: ' : '';
            $translation .= $key;
        }

        // call sprintf on translation with additional params
        if (!empty($params)) {
            // No need for call_user_func_array, just unpack the params
            $translation = sprintf($translation, ...$params);
        }

        return trim($translation);
    }

    private function getModuleFileTranslation(int $moduleId): ?cModuleFileTranslation
    {
        if (!array_key_exists($moduleId, $this->moduleFileTranslations)) {
            try {
                $this->moduleFileTranslations[$moduleId] = new cModuleFileTranslation($moduleId, true);
            } catch (cInvalidArgumentException|cException $exception) {
                $exception->log();
                $this->moduleFileTranslations[$moduleId] = null;
            }
        }

        return $this->moduleFileTranslations[$moduleId];
    }
}
