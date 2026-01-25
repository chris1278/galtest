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

		$this->php_ini			= $php_ini;

		$this->upload			= $files_factory->get('upload');
		$this->filespec			= $files_factory->get('filespec');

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

		$php_error		= [];
		$error			= [];
		$ready          = [];


		if ($this->request->is_set_post('upload'))
		{
			//Hier erstellen wir ein Multi array wo die Dateien und Informationen gespeichert werden
			$uploads		= $this->request->variable('upload_test', ['name'=> ['' => ''], 'full_path' => ['' => ''], 'type' => ['' => ''], 'tmp_name' => ['' => ''], 'error' =>  ['' => ''], 'size' => ['' => '']], true, \phpbb\request\request_interface::FILES);
			var_dump($uploads);

			//hier setzen wir den error prefix
			$this->upload->set_error_prefix('SG_ERROR_');

			//wir setzen die größe der Datei fest
			$this->upload->set_max_filesize($this->allowed_filesize);

			//Hier setzen wir den verbotenen content fest
			$forbiden = ['body', 'head', 'html', 'img', 'plaintext', 'a href', 'pre', 'script', 'table', 'title'];

			$this->upload->set_disallowed_content($forbiden);

			//Hier prüfen wir auf die erlaubten dateiendungen
			$sg_png		= $this->config['sg_allowed_png'] == 1 ? 'png' : '';
			$sg_jpg		= $this->config['sg_allowed_jpg'] == 1 ? 'jpg' : '';
			$sg_jpeg	= $this->config['sg_allowed_jpg'] == 1 ? 'jpeg' : '';
			$sg_gif		= $this->config['sg_allowed_gif'] == 1 ? 'gif' : '';
			$sg_bmp		= $this->config['sg_allowed_bmp'] == 1 ? 'bmp' : '';
			$sg_webp	= $this->config['sg_allowed_webp'] == 1 ? 'webp' : '';
			$sg_avif	= $this->config['sg_allowed_avif'] == 1 ? 'avif' : '';

			$sg_allowed_img_formats = [$sg_png, $sg_jpg, $sg_jpeg, $sg_gif, $sg_bmp, $sg_webp, $sg_avif];

			$this->upload->set_allowed_extensions($sg_allowed_img_formats);



			//Hier zählen wir die Maximal enthaltenen Dateien die im Array hochgeladen wurden.
			$file_count		= !empty($uploads['name']) ? count($uploads['name']) : 0;

			//Hier prüfen wir zu erst gegen die Anzahl der Dateien die versucht werden hochzuladen
			if ($file_count <= $this->allowed_total)
			{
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

					$php_error[] = $this->upload->assign_internal_error($upload_ready[$i]['error']);

					var_dump($upload_ready[$i]);

					$file = $this->filespec->set_upload_ary($upload_ready[$i]);
					$this->filespec->set_upload_namespace($this->upload);

					//$this->upload->common_checks($file);
					var_dump($this->upload->valid_content($file));
					$file->init_error();

					$error = $file->error;


					if (empty($error))
					{

						$ready[] = 'Upload ok';
					}
				}
			}
			else
			{
				$error[] = 'Fehler: Zuviele Dateien ausgewählt. Maximal erlaubte anzahl an gleichzeitig hochzuladendenen Dateien: ' . $this->allowed_total . '<br>';
			}
		}

		//hier fangen wir die werte mit null ab und löschen diese aus dem array.
		$breakarray = [
			'0' => '<br>',
		];



		$messages = array_merge($error, $breakarray, $ready);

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


	public function test_redirect()
	{
		redirect($this->helper->route('chris1278_galtest_test'));
	}
}
