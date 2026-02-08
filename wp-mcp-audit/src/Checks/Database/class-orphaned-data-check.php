<?php
/**
 * Orphaned data check.
 *
 * @package WpMcpAudit
 */

namespace WpMcpAudit\Checks\Database;

defined( 'ABSPATH' ) || exit;

use WpMcpAudit\Checks\Abstract_Check;

/**
 * Class Orphaned_Data_Check
 *
 * Finds orphaned postmeta, usermeta, and options.
 */
class Orphaned_Data_Check extends Abstract_Check {

	public function get_id(): string {
		return 'orphaned-data';
	}

	public function get_category(): string {
		return 'Database';
	}

	public function get_label(): string {
		return 'Orphaned Data';
	}

	public function run(): array {
		global $wpdb;

		$orphaned_postmeta = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} pm
			 LEFT JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			 WHERE p.ID IS NULL"
		);

		$orphaned_commentmeta = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->commentmeta} cm
			 LEFT JOIN {$wpdb->comments} c ON cm.comment_id = c.comment_ID
			 WHERE c.comment_ID IS NULL"
		);

		$orphaned_term_relationships = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->term_relationships} tr
			 LEFT JOIN {$wpdb->posts} p ON tr.object_id = p.ID
			 WHERE p.ID IS NULL"
		);

		$revisions = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s",
				'revision'
			)
		);

		$trashed = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = %s",
				'trash'
			)
		);

		$spam_comments = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = %s",
				'spam'
			)
		);

		$total_orphaned = $orphaned_postmeta + $orphaned_commentmeta + $orphaned_term_relationships;

		$details = [
			'orphaned_postmeta'           => $orphaned_postmeta,
			'orphaned_commentmeta'        => $orphaned_commentmeta,
			'orphaned_term_relationships' => $orphaned_term_relationships,
			'revisions'                   => $revisions,
			'trashed_posts'               => $trashed,
			'spam_comments'               => $spam_comments,
			'total_orphaned'              => $total_orphaned,
		];

		if ( $total_orphaned > 10000 ) {
			return $this->result(
				'warning',
				6,
				sprintf( '%d orphaned records found. Database cleanup recommended.', $total_orphaned ),
				$details,
				[ 'id' => 'clean-orphaned-data', 'type' => 'automatic' ]
			);
		}

		if ( $total_orphaned > 1000 ) {
			return $this->result(
				'info',
				3,
				sprintf( '%d orphaned records found.', $total_orphaned ),
				$details,
				[ 'id' => 'clean-orphaned-data', 'type' => 'automatic' ]
			);
		}

		return $this->result( 'good', 1, 'No significant orphaned data found.', $details );
	}
}
