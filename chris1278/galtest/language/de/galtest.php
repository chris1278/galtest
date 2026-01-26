<?php
/**
 *
 * Simple Gallery. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2025, Chris1278
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

// DEVELOPERS PLEASE NOTE
//
// All language files should use UTF-8 as their encoding and the files must not contain a BOM.
//
// Placeholders can now contain order information, e.g. instead of
// 'Page %s of %s' you can (and should) write 'Page %1$s of %2$s', this allows
// translators to re-order the output of data while ensuring it remains correct
//
// You do not need this where single placeholders are used, e.g. 'Message %d' is fine
// equally where a string contains only two placeholders which are used to wrap text
// in a url you again do not need to specify an order e.g., 'Click %sHERE%s' is fine
//
// Some characters you may want to copy&paste:
// ’ » “ ” … „“
//

$lang = array_merge($lang, [
	'SCRIPT_MAX_FILE_UPLOAD'					=> 'Du hast versucht mehr Dateien gleichzeitig hochzuladen als Zulässig. Du darfst maximal %1$s Dateien gleichzeitig hochladen. Bitte versuche es nochmal.',
	'SCRIPT_FILESIZE_MISTAKE'					=> 'Mindestens eine deiner Dateien die du versucht hast hochzuladen, haben eine zu Große Dateigröße. Versuche es nochmal und achte darauf das die Dateigrös von %1$s MB nicht überschritten wird.',
	'SG_PHP_INI_ERROR_CODE_1'					=> '<i><u>(PHP Upload - Error)</u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Die Datei überschreitet die erlaubte Dateigröße aus der php.ini von maximal: <u><i>%2$s MB</i></u>',
	'SG_PHP_INI_ERROR_CODE_2'					=> '<i><u>(PHP Upload - Error)</u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Die Datei überschreitet die erlaubte Dateigröße aus der HTML - Begrenzung von maximal: <u><i>%2$s MB</i></u>',
	'SG_PHP_INI_ERROR_CODE_3'					=> '<i><u>(PHP Upload - Error)</u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht komplett hochgeladen (teilweise). Dies kann verschiedene Gründe haben z.B. Server Zeitlimits oder verbindungsprobleme während des Uploads.',
	'SG_PHP_INI_ERROR_CODE_4'					=> '<i><u>(PHP Upload - Error)</u></i> Es wurden keine Dateien ausgewählt!',
	'SG_PHP_INI_ERROR_CODE_6'					=> '<i><u>(PHP Upload - Error)</u></i> In der php.ini wurde kein Temporäres Verzeichnis angegeben.',
	'SG_PHP_INI_ERROR_CODE_7'					=> '<i><u>(PHP Upload - Error)</u></i> Ein Verzeichnis hat nicht die richtigen CHMOD Einstellungen. Bitte prüfen sie ob das Temp oder das Ziel Verzeichnis über die nötige Lese/-Schreib Berechtigung verfügen.',
	'SG_PHP_INI_ERROR_CODE_8'					=> '<i><u>(PHP Upload - Error)</u></i> Der Upload Vorgang wurde aufgrund Konfigurationseinstellungen abgebrochen. Ursache können sein z.B. eine PHP-Erweiterung hat den Datei-Upload gestoppt oder spezielle Einstellungen die das hochladen bestimmter dateien verhindern. ',
	'SG_DIMENSION_ERROR'						=> '<i><u>Fehler: </u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Die Dateientspricht nicht den Anforderungen was Breite und Höhe angeht. Die erforderlichen Masse des Bildes sind, eine Breite von min. <u><i>%2$s px</i></u> bis max. <u><i>%3$s px </i></u>  und eine Höhe von <u><i>%4$s px</i></u> bis max. <u><i>%5$s px </i></u>',
	'SG_ILLEGAL_CONTENT_ERROR'					=> '<i><u>Fehler: </u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Bei der Prüfung auf eine gültige Bilddatei wurde festgestellt das die Datei kein Gültiges Bildformat ist.',
	'SG_UPLOAD_ERROR_FILE_EXIST'				=> '<i><u>Fehler: </u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Die Datei ist im Zielverzeichnis schon vorhanden.',
	'SG_ERROR_DISALLOWED_EXTENSION'				=> '<i><u>Fehler: </u></i> Die Datei: <u><i>%1$s</i></u> wurde nicht hochgeladen. Die Dateiendung <u><i>%1$s</i></u> ist nicht zur Verwendung freigegeben.',
	'SG_UPLOAD_OK'								=> 'Die Datei: <u><i>%1$s</i></u> wurde erfolgreich hochgeladen.',
	'SG_UPLOAD_ERROR_TO_MUCH_FILES'				=> '<i><u>Fehler: </u></i> Du hast mehr DAteien ausgewählt als es erlaubt ist gleichzeitig hoch zu laden. Bitte versuche es erneut und wähle weniger Dateien aus. Die maximale Anzahl an Dateien beträgt: <u><i>%1$s</i></u> Datei(en).',

]);
