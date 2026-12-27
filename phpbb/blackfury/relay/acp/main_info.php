<?php
namespace blackfury\relay\acp;
class main_info {
	public function module() { return array( 'filename' => '\blackfury\relay\acp\main_module', 'title' => 'ACP_BLACKFURY_RELAY', 'modes' => array( 'settings' => array( 'title' => 'ACP_BLACKFURY_RELAY', 'auth' => 'ext_blackfury/relay && acl_a_board', 'cat' => array( 'ACP_BLACKFURY_RELAY' ) ) ) ); }
}
