<?php
namespace blackfury\relay\migrations;
class v010 extends \phpbb\db\migration\migration {
	public function effectively_installed() { return isset( $this->config['blackfury_relay_enabled'] ) && $this->db_tools->sql_table_exists( $this->table_prefix . 'bf_relay_posts' ) && $this->db_tools->sql_table_exists( $this->table_prefix . 'bf_relay_nonces' ); }
	public static function depends_on() { return array( '\phpbb\db\migration\data\v330\v330' ); }
	public function update_schema() {
		return array( 'add_tables' => array(
			$this->table_prefix . 'bf_relay_posts' => array( 'COLUMNS' => array( 'publication' => array( 'VCHAR:64', '' ), 'payload_hash' => array( 'VCHAR:64', '' ), 'topic_id' => array( 'UINT', 0 ), 'post_id' => array( 'UINT', 0 ), 'forum_id' => array( 'UINT', 0 ), 'created' => array( 'TIMESTAMP', 0 ) ), 'PRIMARY_KEY' => 'publication' ),
			$this->table_prefix . 'bf_relay_nonces' => array( 'COLUMNS' => array( 'nonce' => array( 'VCHAR:64', '' ), 'created' => array( 'TIMESTAMP', 0 ) ), 'PRIMARY_KEY' => 'nonce', 'KEYS' => array( 'created' => array( 'INDEX', 'created' ) ) ),
		) );
	}
	public function update_data() { return array(
		array( 'config.add', array( 'blackfury_relay_enabled', 0 ) ),
		array( 'config.add', array( 'blackfury_relay_connection', '' ) ),
		array( 'config.add', array( 'blackfury_relay_source', '' ) ),
		array( 'config.add', array( 'blackfury_relay_user', 0 ) ),
		array( 'config.add', array( 'blackfury_relay_forums', '' ) ),
		array( 'module.add', array( 'acp', 'ACP_CAT_DOT_MODS', 'ACP_BLACKFURY_RELAY' ) ),
		array( 'module.add', array( 'acp', 'ACP_BLACKFURY_RELAY', array( 'module_basename' => '\blackfury\relay\acp\main_module', 'modes' => array( 'settings' ) ) ) ),
	); }
	// Durable publication references intentionally survive disable and purge-data.
	public function revert_data() { return array( array( 'custom', array( array( $this, 'remove_secret' ) ) ) ); }
	public function remove_secret() { $this->db->sql_query( "DELETE FROM {$this->table_prefix}config_text WHERE config_name='blackfury_relay_secret'" ); }
	// Deleting these references could allow previously published articles to be duplicated.
}
