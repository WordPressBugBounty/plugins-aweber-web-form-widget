<?php
    use AWeberWebFormPluginNamespace as AWeberWebformPluginAlias;

    $pluginAdminOptions = get_option($this->adminOptionsName);
    $options = get_option($this->widgetOptionsName);
    $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

    // If the list the admin last had open has nothing needing attention, but
    // some other list does, jump there instead - otherwise the "Landing Pages"
    // badge points at a count with no way to actually find it from this screen.
    $stale_data = $this->getStaleLandingPageDataCached();
    $selected_list_id = $options['selected_landing_page_list_id'];
    $jump_to_stale_list = null;
    if (!empty($stale_data['stale_lists'])) {
        $selected_list_is_stale = false;
        foreach ($stale_data['stale_lists'] as $stale_list) {
            if ($stale_list['id'] === (string) $selected_list_id) {
                $selected_list_is_stale = true;
                break;
            }
        }
        if (!$selected_list_is_stale) {
            $jump_to_stale_list = $stale_data['stale_lists'][0];
            $selected_list_id = $jump_to_stale_list['id'];
        }
    }
?>

<?php if($this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)): ?>
	<div class="aweber-wrapper">
		<div class="aweber-body-wrapper">
			<?php $this->add_alert_message_html('negative', '', 'aweber-hide aweber-forms-error-message'); ?>

			<div class="aweber-body">
				<div class="aweber-card">
					<div class="aweber-card-header">
						<h1>Landing Pages</h1>
						<p>Link an AWeber landing page to a WordPress page, or create a new one to get started.</p>
					</div>

					<?php if ($jump_to_stale_list): ?>
						<?php $this->add_alert_message_html('positive', 'Showing "' . esc_html($jump_to_stale_list['name']) . '" because it has ' . (int) $jump_to_stale_list['count'] . ' landing page(s) that need resyncing.'); ?>
					<?php endif; ?>

					<div class="aweber-list-toolbar">
						<div class="aweber-list-toolbar-field">
							<label for="<?php echo esc_attr($this->widgetOptionsName . '-list'); ?>">List</label>
							<select
								data-selected="<?php echo esc_attr($selected_list_id); ?>"
								class="aweber-form-text <?php echo esc_attr($this->widgetOptionsName . '-list'); ?>"
								data-type="landing_pages"
								name="<?php echo esc_attr($this->widgetOptionsName . '[list]'); ?>"
								id="<?php echo esc_attr($this->widgetOptionsName . '-list'); ?>">
                        <option value="False">Loading AWeber lists</option>
							</select>
						</div>
						<a type="button" href="https://www.aweber.com/users/pages/new" target="_blank" class="aweber-external-link aweber-create-link" data-create-destination="https://www.aweber.com/users/pages/new">
							Create new page in AWeber
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="aweber-external-link-icon" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
						</a>
					</div>

					<div class="landing-pages-list aweber-card-detail">
                    <p>Please wait while the lists from your AWeber account are retrieved.</p>
                </div>
				</div>
			</div>
		</div>
	</div>

	<div class="aweber-modal" id="show-wordpress-pages">
		<div class="aweber-modal-content aweber-modal-lg">
			<div class="aweber-modal-header">
				<h1>Link to a WordPress page</h1>
				<button type="button" class="aweber-modal-close aweber-dismiss-modal" aria-label="Close">&times;</button>
			</div>
			<div class="aweber-modal-body">
				<div class="table-scroll">
					<table class="aweber-forms-table">
						<thead>
							<tr>
								<th>Page Name</th>
								<th>Page Location</th>
								<th></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
				<div id="wordpress-create-page" class="aweber-create-page-row">
					<input type="hidden" value="0" id="landing_page_id">
					<div class="aweber-field">
						<label for="aweber-page-name-input">Page name</label>
						<input type="text" id="aweber-page-name-input" name="aweber-page-name" class="aweber-page-name aweber-form-text" placeholder="New page name" />
					</div>
					<div class="aweber-field">
						<label for="aweber-page-path-input">Page path</label>
						<input type="text" id="aweber-page-path-input" name="aweber-page-path" class="aweber-page-path aweber-form-text" placeholder="/new-page-path" />
					</div>
					<button class="aweber-btn aweber-btn-success aweber-create-page">Create new page &amp; link</button>
				</div>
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
