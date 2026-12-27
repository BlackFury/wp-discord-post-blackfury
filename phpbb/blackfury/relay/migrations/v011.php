<?php
namespace blackfury\relay\migrations;
/** Per-account lease serializes flood checks for simultaneous distinct articles. */
class v011 extends \phpbb\db\migration\migration {
	public static function depends_on() { return array( '\blackfury\relay\migrations\v010' ); }
	public function effectively_installed() { return $this->db_tools->sql_table_exists( $this->table_prefix . 'bf_relay_accounts' ); }
	public function update_schema() {
		return array( 'add_tables' => array( $this->table_prefix . 'bf_relay_accounts' => array( 'COLUMNS' => array( 'user_id' => array( 'UINT', 0 ), 'lease' => array( 'VCHAR:64', '' ), 'expires' => array( 'TIMESTAMP', 0 ) ), 'PRIMARY_KEY' => 'user_id' ) ) );
	}
}
