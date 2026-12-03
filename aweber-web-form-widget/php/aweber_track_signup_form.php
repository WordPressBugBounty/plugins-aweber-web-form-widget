<?php
    use AWeberWebFormPluginNamespace as AWeberWebformPluginAlias;

    $pluginAdminOptions = get_option($this->adminOptionsName);
    $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
    $options = get_option($this->widgetOptionsName);
?>

<?php if($this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)): ?>
	<div class="aweber-wrapper">
		<div class="aweber-body-wrapper">
			<?php $this->add_alert_message_html('negative', '', 'aweber-hide aweber-forms-error-message'); ?>

			<div class="aweber-body">
				<div class="aweber-card">
					<div class="aweber-card-header">
						<h1>Signup Forms</h1>
						<p>Every form you build in AWeber shows up here &mdash; grab its shortcode or see where it's placed on your site.</p>
					</div>

					<div class="aweber-list-toolbar">
						<div class="aweber-list-toolbar-field">
							<label for="<?php echo esc_attr($this->widgetOptionsName . '-list'); ?>">List</label>
							<select
								data-selected="<?php echo esc_attr($options['selected_signup_form_list_id']); ?>"
								class="aweber-form-text <?php echo esc_attr($this->widgetOptionsName . '-list'); ?>"
								data-type="sigup-form"
								name="<?php echo esc_attr($this->widgetOptionsName . '[list]'); ?>"
								id="<?php echo esc_attr($this->widgetOptionsName . '-list'); ?>">
                        <option value="False">Loading AWeber lists</option>
							</select>
						</div>
						<a type="button" href="https://www.aweber.com/users/forms/new" target="_blank" class="aweber-external-link aweber-create-link" data-create-destination="https://www.aweber.com/users/forms/new">
							Create new form in AWeber
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="aweber-external-link-icon" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
						</a>
					</div>

					<div class="signup-webform-list aweber-card-detail">
                    <p>Please wait while the lists from your AWeber account are retrieved.</p>
                </div>
				</div>

				<!-- Sidebar widget - another way to place a form, informational only -->
				<div class="aweber-card aweber-widget-settings aweber-promo-card aweber-promo-card-stacked">
					<div class="aweber-promo-card-inner">
						<div class="aweber-promo-card-copy">
							<h3>Install your form in a widget area</h3>
							<p>
								Add your AWeber sign-up form to your WordPress sidebar or footer in just a few clicks using the <a href="widgets.php">Widgets page</a> or the block inserter.
							</p>
							<img src="<?php echo esc_url(plugins_url('../widget-settings-preview.png', __FILE__)); ?>" alt="Adding the AWeber Sign Up Form block from the block inserter, shown previewed in the Sidebar and Footer widget areas" class="aweber-promo-card-image" />
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="aweber-modal" id="show-form-locations">
		<div class="aweber-modal-content aweber-modal-md">
			<div class="aweber-modal-header">
				<h1>Sign Up Form Locations</h1>
				<button type="button" class="aweber-modal-close aweber-dismiss-modal" aria-label="Close">&times;</button>
			</div>
			<div class="aweber-modal-body">
				<p>Modal body</p>
			</div>
			<div class="aweber-modal-footer text--xs-right">
				<button class="aweber-btn aweber-btn-primary aweber-dismiss-modal">Done</button>
			</div>
		</div>
	</div>
<?php else: ?>
    <div class="aweber-wrapper">
        <div class="aweber-body-wrapper">
            <?php $this->add_alert_message_html('negative', 'Please reconnect to AWeber Account'); ?>
        </div>
    </div>
<?php endif; ?>
