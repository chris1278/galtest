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
	protected $files_upload;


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
		\phpbb\files\upload $files_upload,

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
		
		$this->files_upload		= $files_upload;
		$this->php_ini			= $php_ini;

	}

	public function set_options()
	{
		$this->language->add_lang('galtest', 'chris1278/galtest');
		/*
		* Hier ermitteln wir den Wert aus der php-ini und ziehen den Wert 1 ab.
		* Problem ist da man das ansonsten nicht gegen prüfen kann.
		*/
		$this->php_ini_max    = $this->php_ini->getString('max_file_uploads') -1;

		//Hier setzen wir die Zahl ein die man im ACP vorgibt in dem script manuel später via config
		$max_file               = $this->config['sg_max_pics_pro_upload'];

		/*
		* Hier wir der wert festgelegt. entweder der eingestellte wert aus dem ACP ausser der
		* überschreitet den Wert aus der php ini. dann wird der aus der php.ini eingesetzt.
		*/
		$this->allowed_total  = ($max_file > $this->php_ini_max) ? $this->php_ini_max : $max_file;

		//Hier die Erlaubte Dateigröße aus dem ACP eintragen in Bytes
		//$max_size = '2097150';
		$max_size = !empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0;

		//Hier die Erlaubte Dateigröße ala php.ini geparst zu bytes.
		$php_ini_max_file_size  =  ini_parse_quantity($this->php_ini->getString('upload_max_filesize'));

		//Hier wird gegen geprüft. Wenn die ACP Grösse die php.ini grösse übersteigt wird die php.ini grösse genutzt
		$this->allowed_filesize = ($max_size > $php_ini_max_file_size) ? $php_ini_max_file_size : $max_size;

		//Hier die Parameter wegen pixel Mus aus dem ACP übernommen werden

		$this->min_width		= $this->config['sg_min_width'];
		$this->max_width 		= $this->config['sg_max_width']; // Maximale erlaubte Breite
		$this->min_height		= $this->config['sg_min_height'];
		$this->max_height 		= $this->config['sg_max_height']; // Maximale erlaubte Höhe

		$this->sg_filespec		= $this->files_factory->get('filespec');

		if (!is_dir($this->root_path . 'images/gallery/test'))
		{
			$this->filesystem->mkdir($this->root_path . 'images/gallery/test');
		}
	}

	public function test()
	{
		$this->set_options();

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
			$this->config->set('sg_min_height', 				$this->request->variable('sg_min_height', ''));
			$this->config->set('sg_max_height', 				$this->request->variable('sg_max_height', ''));
			$this->config->set('sg_min_width', 					$this->request->variable('sg_min_width', ''));
			$this->config->set('sg_max_width', 					$this->request->variable('sg_max_width', ''));
		}

		$filesize = get_formatted_filesize(!empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0, false, ['mb', 'kb', 'b']);

		$this->template->assign_vars([
			'SG_MAX_FILE_SIZE'				=> $filesize['value'],
			'SG_MIN_HEIGHT'					=> $this->config['sg_min_height'],
			'SG_MAX_HEIGHT'					=> $this->config['sg_max_height'],
			'SG_MIN_WIDTH'					=> $this->config['sg_min_width'],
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

		$error	= [];
		$ready	= [];


		if ($this->request->is_set_post('upload'))
		{
			//Hier erstellen wir ein Multi array wo die Dateien und Informationen gespeichert werden
			$uploads		= $this->request->variable('upload_test', ['name'=> ['' => ''], 'full_path' => ['' => ''], 'type' => ['' => ''], 'tmp_name' => ['' => ''], 'error' =>  ['' => ''], 'size' => ['' => '']], true, \phpbb\request\request_interface::FILES);


			//Hier zählen wir die Maximal enthaltenen Dateien die im Array hochgeladen wurden.
			$file_count		= !empty($uploads['name']) ? count($uploads['name']) : 0;

			//Hier prüfen wir zu erst gegen die Anzahl der Dateien die versucht werden hochzuladen
			//if ($file_count <= $this->allowed_total)
			if ($file_count <= $this->allowed_total)
			{

				//hier setzen wir den error prefix
				$this->files_upload->set_error_prefix('SG_ERROR_');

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

					$error[]	=  $this->sg_assign_internal_error($upload_ready[$i]['error'], $upload_ready[$i]['name']);


					if ($upload_ready[$i]['error'] == '' && !empty($upload_ready[$i]['name']))
					{
						$file = $this->sg_filespec->set_upload_ary($upload_ready[$i]);
						$file->init_error();

						//Hier setzen wir den verbotenen content fest
						$forbiden = ['body', 'head', 'html', 'img', 'plaintext', 'a href', 'pre', 'script', 'table', 'title'];

						$this->files_upload->set_disallowed_content($forbiden);

						//Hier prüfen wir auf die erlaubten dateiendungen
						$sg_png		= $this->config['sg_allowed_png'] == 1 ? 'png' : '';
						$sg_jpg		= $this->config['sg_allowed_jpg'] == 1 ? 'jpg' : '';
						$sg_jpeg	= $this->config['sg_allowed_jpg'] == 1 ? 'jpeg' : '';
						$sg_gif		= $this->config['sg_allowed_gif'] == 1 ? 'gif' : '';
						$sg_bmp		= $this->config['sg_allowed_bmp'] == 1 ? 'bmp' : '';
						$sg_webp	= $this->config['sg_allowed_webp'] == 1 ? 'webp' : '';
						$sg_avif	= $this->config['sg_allowed_avif'] == 1 ? 'avif' : '';

						$sg_allowed_img_formats = [$sg_png, $sg_jpg, $sg_jpeg, $sg_gif, $sg_bmp, $sg_webp, $sg_avif];

						$this->files_upload->set_allowed_extensions($sg_allowed_img_formats);

						//wir setzen die größe der Datei fest
						$this->files_upload->set_max_filesize($this->allowed_filesize);

						//hier prüfen wir mal ob es sich auch um eine echte bilddatei
						if (exif_imagetype($upload_ready[$i]['tmp_name']) === false)
						{
							$file->error[] = $this->language->lang('SG_ILLEGAL_CONTENT_ERROR', upload_ready[$i]['name']);
						}

						//wir lesen die breite und die höhe ein array ein.
						$meta_info = [
							'width'		=>	getimagesize($upload_ready[$i]['tmp_name'])['0'],
							'height'	=>	getimagesize($upload_ready[$i]['tmp_name'])['1'],
						];

						//Hier prüfen wir ob die wert entsprechen andernfalls fehlermeldung
						if(
							$meta_info['width'] > $this->max_width ||
							$meta_info['height'] > $this->max_height ||
							$meta_info['width'] < $this->min_width ||
							$meta_info['height'] < $this->min_height)
						{
								$file->error[] = $this->language->lang('SG_DIMENSION_ERROR', $upload_ready[$i]['name'], $this->min_width, $this->max_width, $this->min_height, $this->max_height);
						}

						$this->files_upload->common_checks($file);
						$error = $file->error;

						if (empty($file->error))
						{
							$from		= $upload_ready[$i]['tmp_name'];
							$to			= $this->root_path . 'images/gallery/test/' . $upload_ready[$i]['name'];
							//Hier prüfen wir ob der Dateiname im Verzeichnis schon exisitert. Andernfalls wird der upload abgebrochen
							if (!file_exists($to))
							{
								rename($from, $to);

								//hier dann noch die eintragungen für die datenbank
								$ready[] = $this->language->lang('SG_UPLOAD_OK', $upload_ready[$i]['name']);
							}
							else
							{
								//Wir prüfen sicherheitshalber nochmal ob die temp datei wirklich nicht mehr existiert
								if (file_exists($upload_ready[$i]['tmp_name']))
								{
									unlink($upload_ready[$i]['tmp_name']);
								}
								$ready[] = $this->language->lang('SG_UPLOAD_ERROR_FILE_EXIST', $upload_ready[$i]['name']);
							}
						}
					}
					sleep(1);
				}
			}
			else
			{
				$error[] = $this->language->lang('SG_UPLOAD_ERROR_TO_MUCH_FILES', $this->allowed_total);
			}
		}

		//hier fangen wir die werte mit null ab und löschen diese aus dem array.
		$breakarray = [
			'0' => '<br>',
		];

		$messages = array_merge($error, $breakarray, $ready);

		if ($this->request->is_set_post('del_final_files'))
		{
			$this->sg_filemanager->remove_all_files_form_directory('test');
			$messages[] = 'Alle Dateien im Finalen Upload verzeichnis wurden gelöscht';
		}

		$this->template->assign_vars([
			//hier geben wir die Maximale dateigrösse an entweder im acp erlaubt maximal jedoch die php.ini wert
			'SCRIPT_MAX_FILE_UPLOAD'	=> $this->language->lang('SCRIPT_MAX_FILE_UPLOAD', $this->allowed_total),
			'UPLOAD_MAX'				=> $this->php_ini_max,
			'SCRIPT_FILESIZE_MISTAKE'	=> $this->language->lang('SCRIPT_FILESIZE_MISTAKE', $this->allowed_filesize),
			'MAX_FILE_SIZE'				=> $this->allowed_filesize,
			'TEST' 						=> !empty($messages) ? implode('<br>', $messages) : 'Keine Meldung Vorhanden!',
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
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_1', $filename, $this->allowed_filesize);
			break;

			case UPLOAD_ERR_FORM_SIZE:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_2', $filename, $this->allowed_filesize);
			break;

			case UPLOAD_ERR_PARTIAL:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_3', $filename);
			break;

			case UPLOAD_ERR_NO_FILE:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_4');
			break;

			case UPLOAD_ERR_NO_TMP_DIR:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_6');
			break;

			case UPLOAD_ERR_CANT_WRITE:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_7');
			break;

			case UPLOAD_ERR_EXTENSION:
				$error	= $this->language->lang('SG_PHP_INI_ERROR_CODE_8');
			break;
		}

		return !empty($error) ? $error : null;
	}

	public function test_redirect()
	{
		redirect($this->helper->route('chris1278_galtest_test'));
	}
}
