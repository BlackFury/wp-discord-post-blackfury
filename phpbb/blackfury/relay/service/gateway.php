<?php
namespace blackfury\relay\service;
/** Native posting boundary. Durable claims are never automatically released after an uncertain send. */
class gateway {
	private $db, $config, $user, $auth, $text, $prefix, $root, $ext;
	public function __construct( $db, $config, $user, $auth, $text, $prefix, $root, $ext ) {
		$this->db = $db; $this->config = $config; $this->user = $user; $this->auth = $auth; $this->text = $text; $this->prefix = $prefix; $this->root = $root; $this->ext = $ext;
	}
	private function reply( $code, $status, $extra = array() ) { return array( $code, array_merge( array( 'protocol' => 1, 'status' => $status ), $extra ) ); }
	private function row( $sql ) {
		$result = $this->db->sql_query( $sql );
		$row = $this->db->sql_fetchrow( $result );
		$this->db->sql_freeresult( $result );
		return $row;
	}
	private function unique( $table, $values ) {
		$this->db->sql_return_on_error( true );
		$result = $this->db->sql_query( 'INSERT INTO ' . $table . ' ' . $this->db->sql_build_array( 'INSERT', $values ) );
		$this->db->sql_return_on_error( false );
		return false !== $result;
	}
	public function handle( $operation, array $headers, $body, $secure ) {
		if ( ! $secure || empty( $this->config['blackfury_relay_enabled'] ) ) { return $this->reply( 403, 'disabled' ); }
		if ( ! in_array( $operation, array( 'check', 'publish', 'status' ), true ) || ! is_string( $body ) || strlen( $body ) > 65536 ) { return $this->reply( 400, 'invalid' ); }
		$connection = $headers['connection'] ?? ''; $time = $headers['time'] ?? ''; $nonce = $headers['nonce'] ?? ''; $signature = $headers['signature'] ?? '';
		$secret = $this->text->get( 'blackfury_relay_secret' );
		if ( ! is_string( $connection ) || ! is_string( $time ) || ! is_string( $nonce ) || ! is_string( $signature ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $connection ) || $connection !== ( $this->config['blackfury_relay_connection'] ?? '' ) || ! ctype_digit( $time ) || abs( time() - (int) $time ) > 300 || ! preg_match( '/^[a-zA-Z0-9-]{16,64}$/D', $nonce ) || ! is_string( $secret ) || strlen( $secret ) < 32 || ! preg_match( '/^[a-f0-9]{64}$/D', $signature ) ) { return $this->reply( 401, 'unauthorized' ); }
		$signed = "1\n$connection\n$operation\n$time\n$nonce\n" . hash( 'sha256', $body );
		if ( ! hash_equals( hash_hmac( 'sha256', $signed, $secret ), $signature ) ) { return $this->reply( 401, 'unauthorized' ); }
		$this->db->sql_query( 'DELETE FROM ' . $this->prefix . 'bf_relay_nonces WHERE created < ' . ( time() - 600 ) );
		if ( ! $this->unique( $this->prefix . 'bf_relay_nonces', array( 'nonce' => hash( 'sha256', $connection . ':' . $nonce ), 'created' => time() ) ) ) { return $this->reply( 401, 'replay' ); }
		$payload = json_decode( $body, true );
		$forum_id = $payload['forum_id'] ?? null;
		if ( ! is_array( $payload ) || ! is_int( $forum_id ) || ! in_array( (string) $forum_id, explode( ',', $this->config['blackfury_relay_forums'] ?? '' ), true ) ) { return $this->reply( 403, 'forum_denied' ); }
		// Temporarily bind native phpBB posting to the account selected by the forum administrator.
		$row = $this->row( 'SELECT * FROM ' . USERS_TABLE . ' WHERE user_id=' . (int) ( $this->config['blackfury_relay_user'] ?? 0 ) );
		if ( ! $row || USER_NORMAL !== (int) $row['user_type'] || empty( $row['user_id'] ) || ANONYMOUS === (int) $row['user_id'] || ! empty( $this->config['board_disable'] ) ) { return $this->reply( 403, 'account_denied' ); }
		$saved = $this->user->data;
		$row['is_registered'] = true; $row['is_bot'] = false;
		$this->user->data = $row; $this->auth->acl( $row );
		try { return $this->authorized( $operation, $payload, $forum_id, $connection ); }
		finally { $this->user->data = $saved; $this->auth->acl( $saved ); }
	}
	private function authorized( $operation, $payload, $forum_id, $connection ) {
		$forum = $this->row( 'SELECT * FROM ' . FORUMS_TABLE . ' WHERE forum_id=' . $forum_id );
		if ( ! $forum || FORUM_POST !== (int) $forum['forum_type'] || ITEM_LOCKED === (int) $forum['forum_status'] || ! empty( $forum['forum_password'] ) || ! $this->auth->acl_get( 'f_list', $forum_id ) || ! $this->auth->acl_get( 'f_read', $forum_id ) || ! $this->auth->acl_get( 'f_post', $forum_id ) ) { return $this->reply( 403, 'permissions' ); }
		// A ban applies to the bound account, independently of the visitor reaching this route.
		$ban = $this->user->check_ban( (int) $this->user->data['user_id'], false, $this->user->data['user_email'], true );
		if ( $ban ) { return $this->reply( 403, 'account_denied' ); }
		if ( ! $this->config['allow_post_links'] || ! $this->config['allow_bbcode'] || ! $this->auth->acl_get( 'f_bbcode', $forum_id ) ) { return $this->reply( 403, 'format_permissions' ); }
		if ( 'check' === $operation ) { return $this->reply( 200, 'ready', array( 'forum_id' => $forum_id, 'can_image' => (bool) ( $this->config['allow_bbcode'] && $this->auth->acl_get( 'f_bbcode', $forum_id ) && $this->auth->acl_get( 'f_img', $forum_id ) ) ) ); }
		$reference = $payload['reference'] ?? '';
		if ( ! is_string( $reference ) || ! preg_match( '/^[a-zA-Z0-9-]{16,64}$/D', $reference ) ) { return $this->reply( 400, 'invalid_reference' ); }
		$key = hash( 'sha256', $connection . ':' . $reference );
		$table = $this->prefix . 'bf_relay_posts';
		$where = "publication='" . $this->db->sql_escape( $key ) . "'";
		$existing = $this->row( "SELECT * FROM $table WHERE $where" );
		if ( 'status' === $operation ) { return $existing ? $this->status( $existing, $forum_id ) : $this->reply( 404, 'not_found' ); }
		$article = $payload['article'] ?? null;
		if ( ! is_array( $article ) || ! is_string( $article['title'] ?? null ) || ! is_string( $article['introduction'] ?? null ) || ! is_string( $article['url'] ?? null ) || ! is_string( $article['image'] ?? null ) || '' === trim( $article['title'] ) || mb_strlen( $article['title'] ) > 120 || mb_strlen( $article['introduction'] ) > 10000 || ! self::url( $article['url'] ) || ( $article['image'] && ! self::url( $article['image'] ) ) ) { return $this->reply( 422, 'invalid_article' ); }
		$source = rtrim( $this->config['blackfury_relay_source'] ?? '', '/' ) . '/';
		if ( ! self::url( $source ) || 0 !== strpos( $article['url'], $source ) ) { return $this->reply( 403, 'source_denied' ); }
		if ( ! $this->config['allow_bbcode'] || ! $this->auth->acl_get( 'f_bbcode', $forum_id ) || ! $this->config['allow_post_links'] || ( $article['image'] && ! $this->auth->acl_get( 'f_img', $forum_id ) ) ) { return $this->reply( 403, 'format_permissions' ); }
		$hash = hash( 'sha256', json_encode( array( $forum_id, $article ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		if ( $existing ) { return hash_equals( $existing['payload_hash'], $hash ) ? $this->status( $existing, $forum_id ) : $this->reply( 409, 'conflict' ); }
		require_once $this->root . 'includes/functions_posting.' . $this->ext;
		$prepared = $this->prepare_message( $article );
		if ( false === $prepared ) { return $this->reply( 422, 'invalid_message' ); }
		$lease = null; $actor = (int) $this->user->data['user_id']; $accounts = $this->prefix . 'bf_relay_accounts';
		$interval = (int) $this->config['flood_interval'];
		if ( $interval > 0 && ! $this->auth->acl_get( 'u_ignoreflood' ) && ! $this->auth->acl_get( 'f_ignoreflood', $forum_id ) ) {
			$this->db->sql_query( "DELETE FROM $accounts WHERE user_id=$actor AND expires < " . time() );
			$lease = bin2hex( random_bytes( 16 ) );
			if ( ! $this->unique( $accounts, array( 'user_id' => $actor, 'lease' => $lease, 'expires' => time() + 300 ) ) ) { return $this->reply( 429, 'rate_limit', array( 'retry_after' => 30 ) ); }
		}
		try {
			if ( null !== $lease ) {
				$actor_row = $this->row( 'SELECT user_lastpost_time FROM ' . USERS_TABLE . " WHERE user_id=$actor" );
				$remaining = $interval - ( time() - (int) $actor_row['user_lastpost_time'] );
				if ( $remaining > 0 ) { return $this->reply( 429, 'rate_limit', array( 'retry_after' => $remaining ) ); }
			}
			if ( ! $this->unique( $table, array( 'publication' => $key, 'payload_hash' => $hash, 'forum_id' => $forum_id, 'topic_id' => 0, 'post_id' => 0, 'created' => time() ) ) ) { return $this->reply( 409, 'unconfirmed' ); }
			// After this durable claim, any worker death needs reconciliation, never automatic release.
			$message = $prepared['message'];
			$data = array( 'forum_id' => $forum_id, 'topic_title' => htmlspecialchars( $article['title'], ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8' ), 'icon_id' => 0, 'enable_bbcode' => true, 'enable_smilies' => false, 'enable_urls' => true, 'enable_sig' => false, 'message' => $message, 'message_md5' => md5( $message ), 'bbcode_bitfield' => $prepared['bitfield'], 'bbcode_uid' => $prepared['uid'], 'post_edit_locked' => 0, 'notify_set' => false, 'notify' => false, 'post_time' => time(), 'forum_name' => $forum['forum_name'], 'enable_indexing' => true );
			$poll = array();
			submit_post( 'post', $data['topic_title'], $this->user->data['username'], POST_NORMAL, $poll, $data );
			if ( empty( $data['topic_id'] ) || empty( $data['post_id'] ) ) { return $this->reply( 409, 'unconfirmed' ); }
			$this->db->sql_query( "UPDATE $table SET topic_id=" . (int) $data['topic_id'] . ', post_id=' . (int) $data['post_id'] . " WHERE $where" );
			return $this->status( array( 'topic_id' => $data['topic_id'], 'post_id' => $data['post_id'], 'forum_id' => $forum_id ), $forum_id );
		} finally {
			if ( null !== $lease ) { $this->db->sql_query( "DELETE FROM $accounts WHERE user_id=$actor AND lease='" . $this->db->sql_escape( $lease ) . "'" ); }
		}
	}
	/** Parse only our formatting. Insert the author's introduction as XML text after parsing. */
	private function prepare_message( array $article ) {
		if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', $article['introduction'] ) ) { return false; }
		$footer = '';
		if ( $article['image'] ) { $footer .= '[url=' . $article['url'] . '][img]' . $article['image'] . "[/img][/url]\n\n"; }
		$footer .= '[url=' . $article['url'] . ']Lire l’article complet[/url]';
		$literal = htmlspecialchars( $article['introduction'], ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8' );
		$validation = $literal . "\n\n" . $footer;
		$uid = ''; $bitfield = ''; $flags = 0;
		if ( generate_text_for_storage( $validation, $uid, $bitfield, $flags, false, false, false, false, false, false, false ) ) { return false; }
		// Equal character counts keep the native min/max checks identical in both passes.
		$placeholder = str_repeat( 'X', mb_strlen( $literal, 'UTF-8' ) );
		$message = $placeholder . "\n\n" . $footer;
		if ( generate_text_for_storage( $message, $uid, $bitfield, $flags, true, true, false, true, false, false, true ) ) { return false; }
		if ( '' !== $placeholder ) {
			$document = new \DOMDocument();
			$prior = libxml_use_internal_errors( true );
			$loaded = $document->loadXML( $message, LIBXML_NONET );
			libxml_clear_errors(); libxml_use_internal_errors( $prior );
			if ( ! $loaded ) { return false; }
			$replaced = false;
			foreach ( ( new \DOMXPath( $document ) )->query( '//text()' ) as $node ) {
				$at = strpos( $node->nodeValue, $placeholder );
				if ( false !== $at ) { $node->nodeValue = substr( $node->nodeValue, 0, $at ) . $article['introduction'] . substr( $node->nodeValue, $at + strlen( $placeholder ) ); $replaced = true; break; }
			}
			if ( ! $replaced ) { return false; }
			$message = $document->saveXML( $document->documentElement );
		}
		return compact( 'message', 'uid', 'bitfield' );
	}
	private function status( $record, $forum_id ) {
		if ( (int) $record['forum_id'] !== $forum_id ) { return $this->reply( 409, 'conflict' ); }
		if ( ! $record['topic_id'] || ! $record['post_id'] ) { return $this->reply( 409, 'unconfirmed' ); }
		$post = $this->row( 'SELECT post_visibility, forum_id FROM ' . POSTS_TABLE . ' WHERE post_id=' . (int) $record['post_id'] . ' AND topic_id=' . (int) $record['topic_id'] );
		if ( ! $post || (int) $post['forum_id'] !== $forum_id || ITEM_DELETED === (int) $post['post_visibility'] ) { return $this->reply( 410, 'removed' ); }
		return $this->reply( 200, ITEM_APPROVED === (int) $post['post_visibility'] ? 'accepted' : 'moderated', array( 'forum_id' => $forum_id, 'topic_id' => (int) $record['topic_id'], 'post_id' => (int) $record['post_id'] ) );
	}
	public static function url( $url ) {
		if ( is_string( $url ) && html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) !== $url ) { return false; }
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\[\]<>"\'\\\\]/', $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) { return false; }
		$p = parse_url( $url );
		return $p && 'https' === ( $p['scheme'] ?? '' ) && ! isset( $p['user'] ) && ! isset( $p['pass'] ) && ! isset( $p['port'] );
	}
}
