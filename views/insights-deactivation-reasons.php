<?php
/**
 * @var SE_License_SDK_Insights $this
 * @var array $reasons
 * @var array $dataCollectionList Plain-language list of data points sent when the user opts in.
 * @var string $serverHost License/feedback server host (e.g. store.kodezen.com).
 * @var string $privacyPolicyUrl Vendor privacy policy URL (may be empty).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$offerRemoval = $this->can_offer_data_removal();
$removalTexts = $offerRemoval ? $this->get_data_removal_texts() : [];
?>
	<div class="se-sdk-deactivation-modal--wrap reason">
		<div class="se-sdk-deactivation-modal--header">
			<h3>
				<?php if ( $this->client->getProductLogo() ) { ?>
					<img height="32" src="<?php echo esc_attr( $this->client->getProductLogo() ); ?>" alt="<?php echo esc_attr( $this->client->getPackageName() ); ?>">
				<?php } ?>
				<?php
				if ( $offerRemoval ) {
					/* translators: %s: plugin name */
					echo esc_html( sprintf( __( 'Deactivate %s', 'storeengine-sdk' ), $this->client->getPackageName() ) );
				} else {
					esc_html_e( 'Quick Feedback', 'storeengine-sdk' );
				}
				?>
			</h3>
			<a href="javascript:void 0;" class="se-sdk-deactivation-modal--close" aria-label="<?php esc_attr_e( 'Close', 'storeengine-sdk' ); ?>">
				<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24">
					<path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"></path>
				</svg>
			</a>
		</div>
		<div class="se-sdk-deactivation-modal--body">
			<?php if ( $offerRemoval ) { ?>
				<fieldset class="se-sdk-data-removal">
					<legend><?php echo esc_html( $removalTexts['title'] ); ?></legend>
					<div class="se-sdk-data-removal--options">
						<?php foreach ( [ '0' => 'keep', '1' => 'delete' ] as $value => $option ) { ?>
							<label class="se-sdk-data-removal--option is-<?php echo esc_attr( $option . ( 'delete' === $option ? ' is-chosen' : '' ) ); ?>">
								<input type="radio" name="<?php echo esc_attr( $this->client->getSlug() ); ?>-data-removal" value="<?php echo esc_attr( $value ); ?>" <?php checked( 'delete', $option ); ?>>
								<span>
									<strong><?php echo esc_html( $removalTexts[ $option . '_label' ] ); ?></strong>
									<span><?php echo esc_html( $removalTexts[ $option . '_text' ] ); ?></span>
								</span>
							</label>
						<?php } ?>
					</div>
					<p class="se-sdk-data-removal--note"><?php echo esc_html( $removalTexts['note'] ); ?></p>
				</fieldset>
			<?php } ?>
			<div class="feedback-message">
				<?php printf(
						__( 'If you have a moment, please let us know why you are deactivating %s.', 'storeengine-sdk' ),
					'<strong>' . esc_html( $this->client->getPackageName() ) . '</strong>',
				); ?>
			</div>
			<?php if ( ! empty( $showSupportTicket ) && ! empty( $this->supportURL ) ) { ?>
				<div class="se-sdk-deactivation-modal--open-ticket">
					<span><?php esc_html_e( 'If you face any issues, please create a support ticket', 'storeengine-sdk' ); ?></span>
					<a class="open-ticket-link" href="<?php echo esc_url( $this->supportURL ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open a Ticket', 'storeengine-sdk' ); ?>
						<svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M0.528636 0.528636C0.788986 0.268287 1.211 0.268287 1.47134 0.528636L5.47134 4.52864C5.73169 4.78899 5.73169 5.211 5.47134 5.47134L1.47134 9.47134C1.211 9.7317 0.788986 9.7317 0.528636 9.47134C0.268287 9.211 0.268287 8.78899 0.528636 8.52864L4.05728 4.99999L0.528636 1.47134C0.268287 1.211 0.268287 0.788986 0.528636 0.528636Z"/>
						</svg>
					</a>
				</div>
			<?php } ?>
			<ul class="reasons">
				<?php foreach ( $reasons as $reason ) { ?>
					<li class="reason-item" data-type="<?php echo esc_attr( $reason['type'] ); ?>" data-placeholder="<?php echo esc_attr( $reason['placeholder'] ); ?>">
						<label>
							<input class="reason-type" type="radio" name="<?php echo esc_attr( $this->client->getSlug() ); ?>-selected-reason" value="<?php echo esc_attr( $reason['id'] ); ?>"> <?php echo esc_html( $reason['text'] ); ?>
						</label>
					</li>
				<?php } ?>
			</ul>

			<div class="se-sdk-deactivation-modal--consent">
				<details class="se-sdk-consent-details">
					<summary class="se-sdk-consent-summary"><?php esc_html_e( 'What data do we collect?', 'storeengine-sdk' ); ?></summary>
					<div class="se-sdk-consent-content">
						<p class="se-sdk-consent-intro">
							<?php
							printf(
							/* translators: %s: server host name, e.g. store.kodezen.com */
								esc_html__( 'When you click "Submit & Deactivate", your selected reason and the following information about your site are sent to %s to help us improve the plugin:', 'storeengine-sdk' ),
								'<strong>' . esc_html( $serverHost ) . '</strong>'
							);
							?>
						</p>
						<ul class="se-sdk-consent-list">
							<?php foreach ( $dataCollectionList as $dataPoint ) { ?>
								<li><?php echo esc_html( $dataPoint ); ?></li>
							<?php } ?>
						</ul>
						<p class="se-sdk-consent-note">
							<?php esc_html_e( 'Prefer not to share this? Choose "Skip & Deactivate" and nothing is sent.', 'storeengine-sdk' ); ?>
							<?php if ( ! empty( $privacyPolicyUrl ) ) { ?>
								<a href="<?php echo esc_url( $privacyPolicyUrl ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Privacy Policy', 'storeengine-sdk' ); ?>
								</a>
							<?php } ?>
						</p>
					</div>
				</details>
			</div>

		</div>
		<div class="se-sdk-deactivation-modal--footer">
			<button class="button send-reason"><?php esc_html_e( 'Submit & Deactivate', 'storeengine-sdk' ); ?></button>
			<button class="button button-link dont-bother-me"><?php esc_html_e( 'Skip & Deactivate', 'storeengine-sdk' ); ?></button>
		</div>
	</div>
	<?php if ( $offerRemoval ) { $confirmId = $this->client->getSlug() . '-se-sdk-confirm-removal'; ?>
		<div class="se-sdk-deactivation-modal--wrap confirm-removal" role="alertdialog" aria-labelledby="<?php echo esc_attr( $confirmId ); ?>-title" aria-describedby="<?php echo esc_attr( $confirmId ); ?>-text" style="display: none;">
			<div class="se-sdk-confirm-removal--content">
				<span class="se-sdk-confirm-removal--icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
				</span>
				<div>
					<h3 id="<?php echo esc_attr( $confirmId ); ?>-title"><?php echo esc_html( $removalTexts['delete_label'] ); ?>?</h3>
					<p id="<?php echo esc_attr( $confirmId ); ?>-text"><?php echo esc_html( $removalTexts['confirm'] ); ?></p>
				</div>
			</div>
			<div class="se-sdk-deactivation-modal--footer">
				<button type="button" class="button button-link cancel-removal"><?php esc_html_e( 'Go back', 'storeengine-sdk' ); ?></button>
				<button type="button" class="button keep-data"><?php esc_html_e( 'Keep data & Deactivate', 'storeengine-sdk' ); ?></button>
				<button type="button" class="button accept-removal"><?php esc_html_e( 'Confirm & Deactivate', 'storeengine-sdk' ); ?></button>
			</div>
		</div>
	<?php } ?>
<?php
