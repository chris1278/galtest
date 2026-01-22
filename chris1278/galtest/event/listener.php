<?php
/**
 *
 * Simple Gallery. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2025, Chris1278
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace chris1278\gallery\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	protected $config;
	protected $helper;
	protected $request;
	protected $language;
	protected $template;
	protected $auth;
	protected $sg_filemanager;
	protected $db_manager;
	protected $root_path;
	protected $php_ext;

	public function __construct(
		\phpbb\config\config $config,
		\phpbb\controller\helper $helper,
		\phpbb\request\request $request,
		\phpbb\language\language $language,
		\phpbb\template\template $template,
		\phpbb\auth\auth $auth,
		$sg_filemanager,
		$db_manager,
		$root_path,
		$php_ext
	)
	{
		$this->config			= $config;
		$this->helper			= $helper;
		$this->request			= $request;
		$this->language			= $language;
		$this->template			= $template;
		$this->auth				= $auth;
		$this->sg_filemanager	= $sg_filemanager;
		$this->db_manager		= $db_manager;
		$this->root_path		= $root_path;
		$this->php_ext			= $php_ext;
	}

	public static function getSubscribedEvents()
	{
		return [
			'core.acp_users_overview_before'			=> 'del_alb_pics_user_delete',
			'core.permissions'							=> 'sg_permissions',
			'core.user_setup'							=> 'load_language_on_setup',
			'core.page_header'							=> 'add_page_header_link',
			'core.viewonline_overwrite_location'		=> 'add_sg_gallery_viewonline',
			'core.ucp_display_module_before'			=> 'ucp_display_module_before',
			'core.modify_mcp_modules_display_option'	=> 'mcp_display_module_before',
			'core.page_header_after'					=> 'show_pic_stat',
			'core.memberlist_view_profile'				=> 'show_profil_stats',
		];
	}

	public function show_profil_stats($event)
	{
		$user_id		= $event['member']['user_id'];

		$rows			= $this->db_manager->ucp_pic_prev($user_id, !empty($this->config['sg_show_profile_prev_total']) ? $this->config['sg_show_profile_prev_total'] : 0);

		$foreachmessage = '';
		$countrows		= '';

		if ($this->config['sg_show_stats_profile_prev'])
		{
			foreach ($rows as $row)
			{
				$info_list		= $this->db_manager->select_star('sg_info', 'sg_info_old_user_id', $row['sg_pic_user_id']);
				$alb_info		= $this->db_manager->select_star('sg_album', 'sg_alb_id', $row['sg_pic_alb_id']);
				$get_user_info	= $this->db_manager->get_user_info($row['sg_pic_user_id']);

				if ($info_list != 'star_error' && $alb_info != 'star_error')
				{
					$get_group_colour	= $this->db_manager->get_group_colour((!empty($get_user_info)) ? $get_user_info['group_id'] : '');

					$this->template->assign_block_vars('sg_show_profile_prev', [
						'SG_VIEW_PIC_URL'		=> $this->helper->route('chris1278_gallery_viewpic') . '?pic_nr=' . $row['sg_pic_id'],
						'SG_PIC_NAME'			=> (!$row['sg_pic_pic_name']) ? $row['sg_pic_file_name'] : $row['sg_pic_pic_name'],
						'SG_VIEW_PIC'			=> generate_board_url() . '/images/gallery/' . $alb_info['sg_alb_owner_dir'] . '/' . $alb_info['sg_alb_directory'] . '/' . $row['sg_pic_file_name'],
						'SG_PIC_OWNER_NAME'		=>  $info_list['sg_info_username'],
						'SG_OWNER_COLOUR'		=> (!empty($get_group_colour['group_colour'])) ? $get_group_colour['group_colour'] : '',
						'SG_PIC_ALB_NAME'		=> $alb_info['sg_alb_name'],
					]);

					$this->template->assign_vars([
						'SHOW_ERROR_MESSAGE'			=> false,
					]);
				}
				else if ($info_list == 'star_error' || $alb_info == 'star_error')
				{
					$foreachmessage = 'error';

					$this->template->assign_vars([

						'SHOW_ERROR_MESSAGE'			=> true,
					]);
				}
			}
		}

		if (empty($foreachmessage) || $foreachmessage == '')
		{
			$countrows = (count($rows) != '0') ? true : false;
		}
		else if ($foreachmessage == 'error')
		{
			$countrows = false;
		}

		$this->template->assign_vars([
			'SG_SHOW_STATS_PROFILE'			=> $this->config['sg_show_stats_profile'],
			'SG_SHOW_STATS_PROFILE_PREV'	=> $this->config['sg_show_stats_profile_prev'],
			'SG_NO_PREV'					=> $countrows,
			'SG_PROFILE_COUNT_ALBS'			=> $this->db_manager->count_user_alb($user_id),
			'SG_PROFILE_COUNT_PICS'			=> $this->db_manager->count_user_pic($user_id),
			'SG_PREV_TOTAL'					=> $this->config['sg_show_profile_prev_total'],
			'SG_USERNAME'					=> $event['member']['username'],
		]);
	}

	public function show_pic_stat()
	{
		$this->template->assign_vars([
			'SG_SHOW_STATS_INDEX'	=> $this->config['sg_show_stats_index'],
			'SG_COUNT_ALBS'			=> $this->language->lang('SG_COUNT_ALBS', $this->db_manager->sg_acp_album_count()),
			'SG_COUNT_PICS'			=> $this->language->lang('SG_COUNT_PICS', $this->db_manager->sg_acp_picture_count()),
		]);
	}

	public function ucp_display_module_before($event)
	{
		$module = $event['module'];

		if (!$this->auth->acl_get('u_sg_user_can_use_personal_gallery'))
		{
			$module->set_display('\chris1278\gallery\ucp\main_module', false, false);
		}
	}

	public function mcp_display_module_before($event)
	{
		$module = $event['module'];

		if (!$this->auth->acl_get('m_sg_moderat'))
		{
			$module->set_display('\chris1278\gallery\mcp\main_module', false, false);
		}
	}

	public function del_alb_pics_user_delete($event)
	{
		$this->language->add_lang('sg_listner_del_user_error', 'chris1278/gallery');
		$sg_info_table	= $this->db_manager->select_star('sg_info', 'sg_info_old_user_id', $event['user_row']['user_id']);
		$backlink		= append_sid("{$this->root_path}adm/index.$this->php_ext", 'i=acp_users&sid=697d301b2acc001c569b4f63689e0235&icat=12&mode=overview');

		if ($sg_info_table != 'star_error')
		{
			$sg_user_check	= ($sg_info_table) ? true : false;

			if ($this->request->variable('delete', 0))
			{
				if (confirm_box(true))
				{
					if ($sg_user_check)
					{
						$del_dir = $this->root_path . 'images/gallery/' . $sg_info_table['sg_info_perm_dir_user_hash'];
						$this->sg_filemanager->del_dir_content($del_dir);

						$del_picture 	= $this->db_manager->del('sg_picture', 'sg_pic_user_id', $sg_info_table['sg_info_old_user_id']);

						if ($del_picture == 'sg_del_error')
						{
							trigger_error($this->language->lang('SG_LISTNER_DEL_PICTURE_ERROR', $backlink), E_USER_WARNING);
						}

						$del_album 		= $this->db_manager->del('sg_album', 'sg_alb_owner_id', $sg_info_table['sg_info_old_user_id']);

						if ($del_album == 'sg_del_error')
						{
							trigger_error($this->language->lang('SG_LISTNER_DEL_ALBUM_ERROR', $backlink), E_USER_WARNING);
						}

						$del_info 		= $this->db_manager->del('sg_info', 'sg_info_old_user_id', $sg_info_table['sg_info_old_user_id']);

						if ($del_info == 'sg_del_error')
						{
							trigger_error($this->language->lang('SG_LISTNER_DEL_INFO_ERROR', $backlink), E_USER_WARNING);
						}
					}
				}
			}
		}
		else
		{
			trigger_error($this->language->lang('SG_LISTNER_DEL_USER_ERROR', $backlink), E_USER_WARNING);
		}
	}

	public function sg_permissions($event)
	{
		$event->update_subarray('categories',	'sg_gallery', 'ACL_CAT_SG_GALLERY');
		$event->update_subarray('permissions',	'u_sg_user_can_show',					['lang' => 'ACL_U_SG_USER_CAN_SHOW',					'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'u_sg_user_can_use_personal_gallery',	['lang' => 'ACL_U_SG_USER_CAN_USE_PERSONAL_GALLERY',	'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'u_sg_user_can_edit_own_album',			['lang' => 'ACL_U_SG_USER_CAN_EDIT_OWN_ALBUM',			'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'u_sg_user_can_delete_own_album',		['lang' => 'ACL_U_SG_USER_CAN_DELETE_OWN_ALBUM',		'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'u_sg_user_can_edit_own_picture',		['lang' => 'ACL_U_SG_USER_CAN_EDIT_OWN_PICTURE',		'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'u_sg_user_can_delete_own_picture',		['lang' => 'ACL_U_SG_USER_CAN_DELETE_OWN_PICTURE',		'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'm_sg_moderat',							['lang' => 'ACL_M_SG_MODERAT',							'cat' => 'sg_gallery']);
		$event->update_subarray('permissions',	'a_sg_moderat',							['lang' => 'ACL_A_SG_MODERAT',							'cat' => 'sg_gallery']);
	}

	public function load_language_on_setup($event)
	{
		$lang_set_ext	= $event['lang_set_ext'];
		$lang_set_ext[] = [
			'ext_name'	=> 'chris1278/gallery',
			'lang_set'	=> 'sg_gallery',
		];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	public function add_page_header_link()
	{
		$this->template->assign_vars([
			'SG_AUTH_SHOW'	=> $this->auth->acl_get('u_sg_user_can_show'),
			'U_SG_ALBUM'	=> $this->helper->route('chris1278_gallery_album'),
		]);
	}

	public function add_sg_gallery_viewonline($event)
	{
		if (phpbb_version_compare(PHP_VERSION, '8.0.0', '>='))
		{
			if (str_contains($event['row']['session_page'], 'sg_gallery') !== false)
			{
				$event['location']		= $this->language->lang('VIEWONLINE_SG_GALLERY');
				$event['location_url']	= $this->helper->route('chris1278_gallery_album');
			}
			else if (str_contains($event['row']['session_page'], 'sg_viewpicture') !== false)
			{
				$option	= substr($event['row']['session_page'], strpos($event['row']['session_page'], '?'));

				$event['location']		= $this->language->lang('VIEWONLINE_SG_PICTURE');
				$event['location_url']	= $this->helper->route('chris1278_gallery_picture') . $option;
			}
			else if (str_contains($event['row']['session_page'], 'sg_viewpic') !== false)
			{
				$option	= substr($event['row']['session_page'], strpos($event['row']['session_page'], '?'));

				$event['location']		= $this->language->lang('VIEWONLINE_SG_VIEWPIC');
				$event['location_url']	= $this->helper->route('chris1278_gallery_viewpic') . $option;
			}
		}
	}
}
