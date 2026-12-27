<?php
namespace blackfury\relay;
/** @license GPL-2.0-or-later @author BlackFury */
class ext extends \phpbb\extension\base {
	public function is_enableable() { global $config; return version_compare( $config['version'], '3.3.17', '>=' ) && version_compare( PHP_VERSION, '7.4', '>=' ) && extension_loaded( 'dom' ); }
}
