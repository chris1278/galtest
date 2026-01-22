<?php
/**
 *
 * Simple Gallery. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2025, Chris1278
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace chris1278\galtest\core;

class file_manager
{
	protected $config;
	protected $files_factory;
	protected $filesystem;
	protected $root_path;

	public function __construct(
		\phpbb\config\config $config,
		\phpbb\files\factory $files_factory,
		\phpbb\filesystem\filesystem_interface $filesystem,
		$root_path
	)
	{
		$this->config			= $config;
		$this->files_factory	= $files_factory;
		$this->filesystem		= $filesystem;
		$this->root_path		= $root_path;
	}

	public function restore_file_not_exist_pic()
	{
		$file_for_copy		= $this->root_path . 'ext/chris1278/gallery/images/image_not_exist.jpg';
		$dir_for_copy		= $this->root_path . 'images/gallery/image_not_exist.jpg';

		copy($file_for_copy, $dir_for_copy );
	}

	public function check_file_exist($missing_file_pic)
	{
		return (!file_exists($missing_file_pic)) ? true : false;
	}

	/*
	* I haven't made any changes here. The regular expression check for allowed characters takes place directly upon input
	* in the ACP and UCP controllers. This ensures that the value $name_for_album contains only uppercase and lowercase
	* letters A-z, as well as underscores, hyphens, and spaces, and nothing else.
	*/
	public function create_directory($value)
	{
		$ground_album		= $value['ground_album'];
		$name_for_album		= $value['name_for_album'];

		if (!$this->filesystem->exists($this->root_path . 'images/gallery/' . $ground_album))
		{
			$this->filesystem->mkdir($this->root_path . 'images/gallery/' . $ground_album);
			$this->filesystem->mkdir($this->root_path . 'images/gallery/' . $ground_album . '/' . $name_for_album);
		}
		else if ($this->filesystem->exists($this->root_path . 'images/gallery/' . $ground_album))
		{
			if (!$this->filesystem->exists($this->root_path . 'images/gallery/' . $ground_album . '/' . $name_for_album))
			{
				$this->filesystem->mkdir($this->root_path . 'images/gallery/' . $ground_album . '/' . $name_for_album);
			}
			else
			{
				return 'dir_exist';
			}
		}
	}

	public function count_files_in_directory($value)
	{
		$directory = $this->root_path . '/images/gallery/' . $value;

		$count_files = glob($directory . "/*");
		$count_pics = count($count_files);

		return $count_pics;
	}

	public function is_writable($dir)
	{
		if ($this->filesystem->is_writable($this->root_path . $dir))
		{
			$is_writable	= true;
		}
		else
		{
			$is_writable	= false;
		}

		return $is_writable;
	}

	public function copy_files($file_for_copy, $dir_for_copy)
	{
		$from		= $this->root_path . 'images/gallery/' . $file_for_copy;
		$to			= $this->root_path . 'images/gallery/' . $dir_for_copy;

		copy($from, $to);
	}

	public function remove_file($value)
	{
		$this->filesystem->remove($this->root_path . 'images/gallery/' . $value);
	}

	public function rename_directory($old_dir, $new_dir)
	{
		if ($this->filesystem->exists($old_dir))
		{
			rename($old_dir, $new_dir);
		}
	}

	public function remove_directory($value)
	{
		if ($this->filesystem->exists($this->root_path . 'images/gallery/' . $value))
		{
			rmdir($this->root_path . 'images/gallery/' . $value);
		}
	}

	public function remove_all_files_form_directory($value)
	{
		$sg_gallery = $this->root_path . 'images/gallery/' . $value;

		if (file_exists($sg_gallery))
		{
			$this->del_files_in_directory($sg_gallery);
		}
	}

	public function del_files_in_directory($directory)
	{

		foreach (glob($directory . '/*') as $file)
		{
			if (is_dir($file))
			{
				$this->del_files_in_directory($file);
			}
			else
			{
				unlink($file);
			}
		}
	}

	public function del_dir_content($targetDir)
	{
		if (file_exists($targetDir))
		{
			if (is_dir($targetDir))
			{
				$files = scandir($targetDir);

				foreach ($files as $file)
				{
					if ($file != "." && $file != "..")
					{
						$fullPath = $targetDir . "/" . $file;

						if (is_dir($fullPath))
						{
							$this->del_dir_content($fullPath);
						}
						else
						{
							unlink($fullPath);
						}
					}
				}

				if (rmdir($targetDir))
				{
					return true;
				}
				else
				{
					return false;
				}
			}
			else
			{
				return unlink($targetDir);
			}
		}
		return false;
	}

	public function upload($user_hash, $selected_album)
	{
		$sg_png		= $this->config['sg_allowed_png'] == 1 ? 'png' : '';
		$sg_jpg		= $this->config['sg_allowed_jpg'] == 1 ? 'jpg' : '';
		$sg_jpeg	= $this->config['sg_allowed_jpg'] == 1 ? 'jpeg' : '';
		$sg_gif		= $this->config['sg_allowed_gif'] == 1 ? 'gif' : '';
		$sg_bmp		= $this->config['sg_allowed_bmp'] == 1 ? 'bmp' : '';
		$sg_webp	= $this->config['sg_allowed_webp'] == 1 ? 'webp' : '';
		$sg_avif	= $this->config['sg_allowed_avif'] == 1 ? 'avif' : '';

		$sg_allowed_img_formats = [$sg_png, $sg_jpg, $sg_jpeg, $sg_gif, $sg_bmp, $sg_webp, $sg_avif];

		$sg_allowed_file_size	= !empty($this->config['sg_max_file_size']) ? $this->config['sg_max_file_size'] : 0;
		$fileupload = $this->files_factory->get('upload')
			->set_allowed_extensions($sg_allowed_img_formats)
			->set_disallowed_content(['body', 'head', 'html', 'img', 'plaintext', 'a href', 'pre', 'script', 'table', 'title'])
			->set_max_filesize($sg_allowed_file_size)
			->set_error_prefix('SG_FILES_ERROR_');

		$upload_file = $fileupload->handle_upload('files.types.form', 'sg_pic_upload');
		var_dump($upload_file);
		$upload_path = '/images/gallery/' . $user_hash .'/' . $selected_album . '/';

		$filename	= $upload_file->get('uploadname');

		$filesize	= $upload_file->get('filesize');

		if (!empty($filename))
		{
			$final_upload_dir_file = $this->root_path . 'images/gallery/' . $user_hash .'/' . $selected_album . '/' . $filename;

			if (!file_exists($final_upload_dir_file))
			{

				$upload_file->move_file($upload_path, true, true, 0644);

				if (file_exists($final_upload_dir_file))
				{
					$checkfile =  exif_imagetype($final_upload_dir_file);

					if ($checkfile == IMAGETYPE_GIF || $checkfile == IMAGETYPE_JPEG || $checkfile == IMAGETYPE_PNG || $checkfile == IMAGETYPE_SWF ||
						$checkfile == IMAGETYPE_PSD || $checkfile == IMAGETYPE_BMP || $checkfile == IMAGETYPE_TIFF_II || $checkfile == IMAGETYPE_TIFF_MM ||
						$checkfile == IMAGETYPE_JPC || $checkfile == IMAGETYPE_JP2 || $checkfile == IMAGETYPE_JPX || $checkfile == IMAGETYPE_JB2 ||
						$checkfile == IMAGETYPE_SWC || $checkfile == IMAGETYPE_IFF || $checkfile == IMAGETYPE_WBMP || $checkfile == IMAGETYPE_XBM ||
						$checkfile == IMAGETYPE_ICO || $checkfile == IMAGETYPE_WEBP || $checkfile == IMAGETYPE_AVIF)
					{
						$message_key = 'picupload_ok';
					}
					else
					{
						$message_key = 'pic_mismatch';
						$this->filesystem->remove($final_upload_dir_file);
					}
				}
			}
			else
			{
				$message_key = 'file_in_directory_exist';
			}
		}

		$error_mesage	= [];

		if (!empty($upload_file->error))
		{
			$message_key = 'file_uplad_error';
			foreach ($upload_file->error as $row)
			{
				$error_mesage[] = $row;
			}
		}

		$return_to_upload = [
			'filename'		=> $filename,
			'filesize'		=> $filesize,
			'message_key'	=> !empty($message_key) ? $message_key : '',
			'error_message'	=> !empty($error_mesage) ? $error_mesage : '',
		];

		return $return_to_upload;
	}
}
