<?php
/**
 * Admin notice shown while a product's data would be deleted with the plugin.
 *
 * @var SE_License_SDK_Insights $this
 * @var array{title: string, text: string, button_text: string, url: string, sites?: array, more?: int} $notice `sites` and `more` on a network only.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="notice notice-error se-sdk-data-removal-notice" role="alert">
	<span class="se-sdk-data-removal-notice--icon" aria-hidden="true">
		<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
	</span>
	<div class="se-sdk-data-removal-notice--body">
		<h3><?php echo esc_html( $notice['title'] ); ?></h3>
		<p><?php echo esc_html( $notice['text'] ); ?></p>
		<?php if ( ! empty( $notice['sites'] ) ) { ?>
			<ul>
				<?php foreach ( $notice['sites'] as $site ) { ?>
					<li>
						<?php if ( $site['url'] ) { ?>
							<a href="<?php echo esc_url( $site['url'] ); ?>"><?php echo esc_html( $site['name'] ); ?></a>
						<?php } else { ?>
							<?php echo esc_html( $site['name'] ); ?>
						<?php } ?>
						(<?php echo esc_html( $site['home'] ); ?>)
					</li>
				<?php } ?>
			</ul>
			<?php if ( $notice['more'] ) { ?>
				<p>
					<?php
					/* translators: %s: number of sites */
					echo esc_html( sprintf( _n( 'And %s more site.', 'And %s more sites.', $notice['more'], 'storeengine-sdk' ), number_format_i18n( $notice['more'] ) ) );
					?>
				</p>
			<?php } ?>
		<?php } ?>
	</div>
	<?php if ( $notice['url'] ) { ?>
		<a class="se-sdk-data-removal-notice--button" href="<?php echo esc_url( $notice['url'] ); ?>"><?php echo esc_html( $notice['button_text'] ); ?></a>
	<?php } ?>
</div>
<?php
SE_License_SDK::add_inline_style( <<<'CSS'
	.notice.se-sdk-data-removal-notice {
		display: flex;
		align-items: center;
		gap: 18px;
		padding: 20px 24px;
		border: 1px solid #f1a9a9;
		border-left: 4px solid #c82a2a;
		border-radius: 4px;
		background: #fff5f5;
	}
	.se-sdk-data-removal-notice--icon {
		display: flex;
		flex: 0 0 52px;
		align-items: center;
		justify-content: center;
		height: 52px;
		border-radius: 12px;
		background: #c82a2a;
		color: #fff;
	}
	.se-sdk-data-removal-notice--body {
		flex: 1 1 auto;
		min-width: 0;
	}
	.se-sdk-data-removal-notice--body h3 {
		margin: 0 0 4px;
		color: #8f1c13;
		font-size: 18px;
		font-weight: 600;
		line-height: 1.4;
	}
	.notice .se-sdk-data-removal-notice--body p {
		max-width: 860px;
		margin: 0;
		padding: 0;
		color: #3c434a;
		font-size: 14px;
		line-height: 1.6;
	}
	.se-sdk-data-removal-notice--body ul {
		margin: 8px 0;
		padding-left: 20px;
		list-style: disc;
		font-size: 14px;
	}
	.notice.se-sdk-data-removal-notice a.se-sdk-data-removal-notice--button {
		flex: 0 0 auto;
		padding: 10px 18px;
		border-radius: 4px;
		background: #c82a2a;
		color: #fff;
		font-size: 14px;
		font-weight: 500;
		line-height: 20px;
		text-decoration: none;
	}
	.notice.se-sdk-data-removal-notice a.se-sdk-data-removal-notice--button:hover,
	.notice.se-sdk-data-removal-notice a.se-sdk-data-removal-notice--button:focus {
		background: #a61f1f;
		color: #fff;
	}
	.notice.se-sdk-data-removal-notice a.se-sdk-data-removal-notice--button:focus {
		box-shadow: 0 0 0 2px #fff, 0 0 0 4px #c82a2a;
	}
	@media (max-width: 782px) {
		.notice.se-sdk-data-removal-notice {
			flex-wrap: wrap;
			align-items: flex-start;
			gap: 14px;
			padding: 16px;
		}
		.se-sdk-data-removal-notice--icon {
			flex-basis: 40px;
			height: 40px;
			border-radius: 10px;
		}
		.se-sdk-data-removal-notice--body {
			flex-basis: calc(100% - 54px);
		}
		.notice.se-sdk-data-removal-notice a.se-sdk-data-removal-notice--button {
			flex-basis: 100%;
			box-sizing: border-box;
			text-align: center;
		}
	}
CSS
);
