<?php
namespace blackfury\relay\acp;
class main_module {
	public $u_action, $tpl_name, $page_title;
	public function main( $id, $mode ) {
		global $config, $phpbb_container, $request, $template, $user, $auth;
		$user->add_lang_ext( 'blackfury/relay', 'relay' );
		if ( ! $auth->acl_get( 'a_board' ) ) { trigger_error( 'NOT_AUTHORISED' ); }
		$this->tpl_name = 'acp_relay'; $this->page_title = 'ACP_BLACKFURY_RELAY';
		add_form_key( 'blackfury_relay' );
		if ( $request->is_set_post( 'submit' ) ) {
			if ( ! check_form_key( 'blackfury_relay' ) ) { trigger_error( 'FORM_INVALID' ); }
			$connection = $request->variable( 'connection', '' ); $source = rtrim( $request->variable( 'source', '' ), '/' ) . '/';
			$forums = array_values( array_unique( array_filter( array_map( 'intval', explode( ',', $request->variable( 'forums', '' ) ) ) ) ) );
			$secret = html_entity_decode( $request->variable( 'secret', '', true ), ENT_QUOTES, 'UTF-8' );
			$text = $phpbb_container->get( 'config_text' );
			if ( '' === $secret ) { $secret = $text->get( 'blackfury_relay_secret' ); }
			if ( ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $connection ) || ! \blackfury\relay\service\gateway::url( $source ) || ! is_string( $secret ) || strlen( $secret ) < 32 || strlen( $secret ) > 256 || ! $forums || count( $forums ) > 50 || min( $forums ) <= 0 ) { trigger_error( $user->lang( 'BFR_INVALID' ) . adm_back_link( $this->u_action ), E_USER_WARNING ); }
			$config->set( 'blackfury_relay_connection', $connection ); $config->set( 'blackfury_relay_source', $source );
			$config->set( 'blackfury_relay_forums', implode( ',', $forums ) ); $config->set( 'blackfury_relay_user', $request->variable( 'user_id', 0 ) );
			$text->set( 'blackfury_relay_secret', $secret );
			$config->set( 'blackfury_relay_enabled', (int) $request->variable( 'enabled', false ) );
			trigger_error( $user->lang( 'CONFIG_UPDATED' ) . adm_back_link( $this->u_action ) );
		}
		$template->assign_vars( array( 'U_ACTION' => $this->u_action, 'BFR_ENABLED' => ! empty( $config['blackfury_relay_enabled'] ), 'BFR_CONNECTION' => $config['blackfury_relay_connection'] ?? '', 'BFR_SOURCE' => $config['blackfury_relay_source'] ?? '', 'BFR_FORUMS' => $config['blackfury_relay_forums'] ?? '', 'BFR_USER' => $config['blackfury_relay_user'] ?? 0 ) );
	}
}
