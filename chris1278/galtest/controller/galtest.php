<?php
/**
 *
 * Simple Gallery. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2025, Chris1278
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace chris1278\galtest\controller;

class galtest
{
	protected $config;
	protected $request;
	protected $template;
	protected $helper;
	protected $language;
	protected $root_path;
	protected $php_ext;
	protected $sg_filemanager;
	protected $files_factory;
	protected $filesystem;
	protected $php_ini;
	protected $plupload;


	public function __construct(
		\phpbb\config\config $config,
		\phpbb\request\request $request,
		\phpbb\template\template $template,
		\phpbb\controller\helper $helper,
		\phpbb\language\language $language,
		$root_path,
		$php_ext,
		$sg_filemanager,
		\phpbb\files\factory $files_factory,
		\phpbb\filesystem\filesystem_interface $filesystem,
		$php_ini,
		\phpbb\plupload\plupload $plupload,

	)
	{
		$this->config			= $config;
		$this->request			= $request;
		$this->template			= $template;
		$this->helper 			= $helper;
		$this->language 		= $language;
		$this->root_path		= $root_path;
		$this->php_ext 			= $php_ext;
		$this->sg_filemanager	= $sg_filemanager;
		$this->files_factory	= $files_factory;
		$this->filesystem		= $filesystem;
		$this->error_prefix 	= '';
		$this->php_ini			= $php_ini;
		$this->plupload 		= $plupload;
	}

	public function set_options()
	{
		/*
		* Hier ermitteln wir den Wert aus der php-ini und ziehen den Wert 1 ab.
		* Problem ist da man das ansonsten nicht gegen prüfen kann.
		*/
		$php_ini_max    = $this->php_ini->getString('max_file_uploads') -1;

		//Hier setzen wir die Zahl ein die man im ACP vorgibt in dem script manuel später via config
		$max_file               = $this->config['sg_max_pics_pro_upload'];

		/*
		* Hier wir der wert festgelegt. entweder der eingestellte wert aus dem ACP ausser der
		* überschreitet den Wert aus der php ini. dann wird der aus der php.ini eingesetzt.
		*/
		$this->allowed_total  = ($max_file > $php_ini_max) ? $php_ini_max : $max_file;

		//Hier die Erlaubte Dateigröße aus dem ACP eintragen in Bytes
		//$max_size = '2097150';
		$max_size = !empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0;

		//Hier die Erlaubte Dateigröße ala php.ini geparst zu bytes.
		$php_ini_max_file_size  =  ini_parse_quantity($this->php_ini->getString('upload_max_filesize'));

		//Hier wird gegen geprüft. Wenn die ACP Grösse die php.ini grösse übersteigt wird die php.ini grösse genutzt
		$this->allowed_filesize  = ($max_size > $php_ini_max_file_size) ? $php_ini_max_file_size : $max_size;

		//Hier die Parameter wegen pixel Mus aus dem ACP übernommen werden

		$this->max_width 	= $this->config['sg_max_width']; // Maximale erlaubte Breite
		$this->max_height = $this->config['sg_max_height']; // Maximale erlaubte Höhe
	}

	public function test()
	{
		$this->set_options();
		//Hier erstellen wir ein Temporäres zielverzeichnis zum speichern der dateinamen nach der prüfung pfrüfung wird im finale gelöscht der code schnipsel
		if (!is_dir($this->root_path . 'images/gallery/test'))
		{
			$this->filesystem->mkdir($this->root_path . 'images/gallery/test');
		}

		//Hier erstellen wir ein Temporäres verzeichnis zum zwischenspeichern der dateinamen zur pfrüfung
		if (!is_dir($this->root_path . 'images/gallery/temp'))
		{
			$this->filesystem->mkdir($this->root_path . 'images/gallery/temp');
		}

		//Hier setzen wir ein Paar Arrays bzw. String Variablen

		//Wir starten den Ablauf des Hochladens

		$add_form_key	= 'chris1278_galtest';
		if ($this->request->is_set_post('submit'))
		{

			if ($this->request->variable('sg_unit_select', '') == 'mb')
			{
				$max_file_size	= round($this->request->variable('sg_max_file_size', 0) * 1048576, PHP_ROUND_HALF_UP);
			}
			else if ($this->request->variable('sg_unit_select', '') == 'kb')
			{
				$max_file_size	= round($this->request->variable('sg_max_file_size', 0) * 1024, PHP_ROUND_HALF_UP);
			}
			else if ($this->request->variable('sg_unit_select', '') == 'b')
			{
				$max_file_size	= $this->request->variable('sg_max_file_size', 0, PHP_ROUND_HALF_UP);
			}



			$this->config->set('sg_max_file_size', 				$max_file_size);
			$this->config->set('sg_allowed_png', 				$this->request->variable('sg_allowed_png', 0));
			$this->config->set('sg_allowed_jpg',				$this->request->variable('sg_allowed_jpg', 0));
			$this->config->set('sg_allowed_gif', 				$this->request->variable('sg_allowed_gif', 0));
			$this->config->set('sg_allowed_bmp', 				$this->request->variable('sg_allowed_bmp', 0));
			$this->config->set('sg_allowed_webp', 				$this->request->variable('sg_allowed_webp', 0));
			$this->config->set('sg_allowed_avif', 				$this->request->variable('sg_allowed_avif', 0));
			$this->config->set('sg_max_pics_pro_upload', 		$this->request->variable('sg_max_pics_pro_upload', ''));
			$this->config->set('sg_max_height', 				$this->request->variable('sg_max_height', ''));
			$this->config->set('sg_max_width', 					$this->request->variable('sg_max_width', ''));


		}

		$filesize = get_formatted_filesize(!empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0, false, ['mb', 'kb', 'b']);

		$this->template->assign_vars([
			'SG_MAX_FILE_SIZE'				=> $filesize['value'],
			'SG_MAX_HEIGHT'					=> $this->config['sg_max_height'],
			'SG_MAX_WIDTH'					=> $this->config['sg_max_width'],
			'SG_UNIT_SELECT'				=> $filesize['si_identifier'],
			'SG_MAX_PICS_PRO_UPLOAD'		=> $this->config['sg_max_pics_pro_upload'],
			'SG_ALLOWED_PNG'				=> $this->config['sg_allowed_png'],
			'SG_ALLOWED_JPG'				=> $this->config['sg_allowed_jpg'],
			'SG_ALLOWED_GIF'				=> $this->config['sg_allowed_gif'],
			'SG_ALLOWED_BMP'				=> $this->config['sg_allowed_bmp'],
			'SG_ALLOWED_WEBP'				=> $this->config['sg_allowed_webp'],
			'SG_ALLOWED_AVIF'				=> $this->config['sg_allowed_avif'],

		]);

		$check_error	= [];
		$ready          = [];
		$check			= [];

		if ($this->request->is_set_post('upload'))
		{
			$filesize = get_formatted_filesize(!empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0, false, ['mb', 'kb', 'b']);
			//Hier erstellen wir ein Multi array wo die Dateien und Informationen gespeichert werden
			$uploads		= $this->request->variable('upload_test', ['name'=> ['' => ''], 'full_path' => ['' => ''], 'type' => ['' => ''], 'tmp_name' => ['' => ''], 'error' =>  ['' => ''], 'size' => ['' => '']], true, \phpbb\request\request_interface::FILES);

			//Hier zählen wir die Maximal enthaltenen Dateien die im Array hochgeladen wurden.
			$file_count		= !empty($uploads['name']) ? count($uploads['name']) : 0;

			//Hier prüfen wir zu erst gegen die Anzahl der Dateien die versucht werden hochzuladen
			if ($file_count <= $this->allowed_total)
			{
				//Hier legen wir das Tempräre Verzeichnis fest
				$temp_dir				= $this->root_path . 'images/gallery/temp/';

				//Hier setzen wir bei jedem durchlauf eine von den Dateien in ein Array um es abzuarbeiten und wir zählen für den eintrag einfach +1 hoch beginnend bei 0
				for ($i = 0; $i < $file_count; $i++)
				{
					$upload_ready[$i] = [
						'name'			=> utf8_basename($uploads['name'][$i]),
						'full_path'		=> $uploads['full_path'][$i],
						'type'			=> $uploads['type'][$i],
						'tmp_name'		=> $uploads['tmp_name'][$i],
						'error'			=> ($uploads['error'][$i]) ? $uploads['error'][$i] : null,
						'size'			=> $uploads['size'][$i]
					];

					/*
					* Hier prüfen wir im Durchlauf jede Datei einzelnen auf Fehler die während des php uploads auftreten
					* Es werden da einfach nur die Standardwerte geprüft die php während des uploads in den error teil des file arrays schreibt
					* Anhand der Zahlen wird eine entsprechende meldung ausgegeben.
					*/
					$check_error[]	=  $this->sg_assign_internal_error($uploads['error'][$i], $uploads['name'][$i]);

					//Hier setzen wir den Original Dateinamen in einen String
					$original_filename		= $uploads['name'][$i];

					//Hier setzen wir einen Hashwert und den Dateinamen welchen wir in das Temp Verzeichnis hochladen damit wir nachfolgende prüfungen machen können
					$hash_filename			= hash('crc32', $uploads['name'][$i]) . '_' .  $original_filename;

					//Hier wird sortiert ob während des Upload ein FEhlercode generiert wird oder nicht. Wenn der Upload der Datei ohne fehler läuft ist der error wert null
					if ($upload_ready[$i]['error'] == null)
					{
						/*
						* Ab dieser Stelle sind die Prüfungen die automatisch während des Uploads ausgeführt werden
						* abgeschlossen. Darum Bauen wir hier nachfolgend eigene Prüfungen ein.
						*/

						/*
						* Da unsere eigenen Prüfungen nicht mit der temp datei gehen (zumindest nicht alle) laden wir die im jeweils aktuellen durchlauf geladene datei
						* in  ein temporäres verzeichnis.
						*/

						//Hier laden wir in das Remp Verzeichnis die Datei im Original hoch mit einem gehashten namen zwecks nachfolgenden prüfungen
						move_uploaded_file($upload_ready[$i]['tmp_name'], $temp_dir . $hash_filename);

						//Hier lesen wir einige daten aus der hochgeladenen datei. und prüfen damit ob bild ist und die abmessungen
						list($width, $height, $type, $attr)	= getimagesize($temp_dir . $hash_filename);

						if ($width > $this->max_width || $height > $this->max_height)
						{
							$check_error[]	= 'Das Bild ' . $original_filename . ' überschreitet die erlaubte Größe. Erlaubte Größe ist: ' . $this->max_width .'px Breit und ' . $this->max_height . 'px hoch. Das Bild wurde nicht hochgeladen';
						}

						//Hier prüfen wir ob die Datei zu groß ist als erlaubt
						if ($this->allowed_filesize <= filesize($temp_dir . $hash_filename))
						{
							$check_error[]	= 'Das Bild ' . $original_filename . ' überschreitet die erlaubte Datei-Größe. Erlaubte Größe ist: ' . $this->allowed_filesize . ' ' . $filesize['si_identifier'];
						}

						//Hier erfolgt die Prüfung auf verbotenen conten. Falls jemand auf die idee kommen sollte eine script datei oder so als bild zu tarnen
						$forbiden = ['body', 'head', 'html', 'img', 'plaintext', 'a href', 'pre', 'script', 'table', 'title'];
						$cont = file_get_contents($temp_dir . $hash_filename);
						foreach ($forbiden as $row)
						{
							//var_dump($row);
							if (str_contains(file_get_contents ($temp_dir . $hash_filename), $row))
							{
								$check[]	= 'content_error';
							}

							if (count($check) > 1)
							{
								$check_error[]	= 'Die Datei: ' . $original_filename . ' wurde nicht hochgeladen weil diese illegalen Code im Quellcode enthält.';
							}
							else
							{
								$check_error[] = '';
							}
						}

						if (!exif_imagetype($temp_dir . $hash_filename))
						{
							$check_error[]	= 'Die Datei: ' . $original_filename . ' wurde nicht hochgeladen weil der Datei kein gbültiges Bildformat hat.';
						}

						//Hier prüfen wir auf die erlaubten dateiendungen
						$sg_png		= $this->config['sg_allowed_png'] == 1 ? IMAGETYPE_PNG : '';
						$sg_jpg		= $this->config['sg_allowed_jpg'] == 1 ? IMAGETYPE_JPEG : '';
						$sg_jpeg	= $this->config['sg_allowed_jpg'] == 1 ? IMAGETYPE_JPEG : '';
						$sg_gif		= $this->config['sg_allowed_gif'] == 1 ? IMAGETYPE_GIF : '';
						$sg_bmp		= $this->config['sg_allowed_bmp'] == 1 ? IMAGETYPE_BMP : '';
						$sg_webp	= $this->config['sg_allowed_webp'] == 1 ? IMAGETYPE_WEBP : '';
						$sg_avif	= $this->config['sg_allowed_avif'] == 1 ? IMAGETYPE_AVIF : '';

						$sg_allowed_img_formats = [$sg_png, $sg_jpg, $sg_jpeg, $sg_gif, $sg_bmp, $sg_webp, $sg_avif];

						if (!in_array(exif_imagetype($temp_dir . $hash_filename), $sg_allowed_img_formats))
						{
							$check_error[]	= 'Die Datei: ' . $original_filename . ' wurde nicht hochgeladen weil der Dateitype nicht erlaubt ist.';
						}
					}

					// hier müssen alle fehler abgearbeitet sein.


					//Hier prüfen wir ob die eigenen Prüfungen der aktuellen Datei einen Fehler aufweist oder nicht
					if (count(array_unique($check_error)) === 1 || empty($check_error))
					{
						/*
						* Nach dem die Vorherige Prüung fehlerfrei durchlaufen ist prüfen wir zu erst ob die Temporäre Datei vorhanden ist
						* um diese dann zu verschieben.
						*/
						if (file_exists($temp_dir . $hash_filename))
						{
							$from		= $this->root_path . 'images/gallery/temp/' . $hash_filename;
							$to			= $this->root_path . 'images/gallery/test/' . $original_filename;
							//Hier prüfen wir ob der Dateiname im Verzeichnis schon exisitert. Andernfalls wird der upload abgebrochen
							if (!file_exists($to))
							{
								rename($from, $to);

								//hier dann noch die eintragungen für die datenbank
								$ready[] = 'Die Datei: ' . $upload_ready[$i]['name'] . ' wurde erfolgreich hochgeladen.';
							}
							else
							{
								unlink($temp_dir . $hash_filename);
								$final_file_exist = 'Die Datei: ' . $original_filename . ' wurde nicht Hochgeladen, da schon eine Datei mit dem gleichen namen vorhanden ist.';
							}
						}
					}
					else
					{
						$message_not_uploaded = 'Die Datei : ' . $original_filename . ' wurde nicht hochgeladen. Diese Datei enthält eine nicht erlaubte Dateiendung!';

						unlink($temp_dir . $hash_filename);
					}
				}
			}
			else
			{
				$check_error[] = 'Fehler: Zuviele Dateien ausgewählt. Maximal erlaubte anzahl an gleichzeitig hochzuladendenen Dateien: ' . $this->allowed_total . '<br>';
			}
		}

		//hier fangen wir die werte mit null ab und löschen diese aus dem array.
		$breakarray = [
			'0' => '<br>',
		];

		$messages_step1 = array_filter(array_merge($check_error, $breakarray, $ready), function($wert)
		{
			// oder return (bool)$wert; um 0 ebenfalls zu entfernen
			return $wert !== null;
		});

		$messages = array_filter($messages_step1);

		if ($this->request->is_set_post('del_temp_files'))
		{
			$this->sg_filemanager->remove_all_files_form_directory('temp');
			$messages[] = 'Alle Dateien im Temporären Upload verzeichnis wurden gelöscht';
		}

		if ($this->request->is_set_post('del_final_files'))
		{
			$this->sg_filemanager->remove_all_files_form_directory('test');
			$messages[] = 'Alle Dateien im Finalen Upload verzeichnis wurden gelöscht';
		}

		$this->template->assign_vars([
			//hier geben wir die Maximale dateigrösse an entweder im acp erlaubt maximal jedoch die php.ini wert
			'MAX_FILE_SIZE'				=> $this->allowed_filesize,
			'TEST' 						=> !empty($messages) ? implode('<br>', $messages) : 'Keine Meldung Vorhanden!',
			'INDEX_TEMP_DIR'			=> implode('<br>', scandir($this->root_path . 'images/gallery/temp')),
			'INDEX_FINAL_DIR'			=> implode('<br>', scandir($this->root_path . 'images/gallery/test')),
		]);

		$page	= 'test.html';

		return $this->helper->render($page);
	}

	public function sg_assign_internal_error($errorlevel, $filename)
	{
		switch ($errorlevel)
		{
			case UPLOAD_ERR_INI_SIZE:
				$error	= '(Server Meldung) Die Datei: ' . $filename . ' wurde nicht hochgeladen. Diese Datei überschreitet die erlaubte Dateigröße von maximal: ' . $this->allowed_filesize;
			break;

			case UPLOAD_ERR_FORM_SIZE:
				$error	= '(Server Meldung) Die Datei: ' . $filename . ' wurde nicht hochgeladen. Diese Datei überschreitet die erlaubte Dateigröße von maximal: ' . $this->allowed_filesize;
			break;

			case UPLOAD_ERR_PARTIAL:
				$error	= '(Server Meldung) Fehler: Die Datei: ' . $filename . ' wurde nicht komplett hochgeladen (teilweise). Dies kann verschiedene Gründe haben z.B. Server Zeitlimits oder verbindungsprobleme während des Uploads.';
			break;

			case UPLOAD_ERR_NO_FILE:
				$error	= '(Server Meldung) Fehler: Keine Datei Ausgewählt.';
			break;

			case UPLOAD_ERR_NO_TMP_DIR:
				$error	= '(Server Meldung) Fehler: In der php.ini wurde kein Temporäres Verzeichnis angegeben.';
			break;

			case UPLOAD_ERR_CANT_WRITE:
				$error	= '(Server Meldung) Es ist ein Problem mit den Dateiberechtigungen des Speicherorts aufgetreten. Bitte prüfen ob Verzeichnis beschreibbar ist.';
			break;

			case UPLOAD_ERR_EXTENSION:
				$error	= '(Server Meldung) Der Upload Vorgang wurde aufgrund Konfigurationseinstellungen abgebrochen. Ursache können sein z.B. eine PHP-Erweiterung hat den Datei-Upload gestoppt oder spezielle Einstellungen die das hochladen bestimmter dateien verhindern.';
			break;
		}

		return !empty($error) ? $error : null;
	}

	public function test_redirect()
	{
		redirect($this->helper->route('chris1278_galtest_test'));
	}
}
