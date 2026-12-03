<?php
    use AWeberWebFormPluginNamespace as AWeberWebformPluginAlias;
?>
    
<div class="aweber-wrapper">
    <div class="aweber-settings-topbar">
        <img src="<?php echo esc_url(plugins_url('../AWeber_inline_logo.svg', __FILE__)); ?>" alt="AWeber" class="aweber-settings-topbar-logo" />
        <a href="https://docs.aweber.com/integrations/integrations/how-do-i-install-the-aweber-for-wordpress-plugin" target="_blank" class="aweber-settings-topbar-help">Help</a>
    </div>
    <form name="aweber_forms_import_form" class="aweber-advance-option-form" method="post" action="options.php">
        <?php wp_nonce_field('update-options'); ?>
        <input type="hidden" name="aweber_forms_import_hidden" value="Y">

        <?php
            settings_fields('AWeberWebformOauth');

            $pluginAdminOptions = get_option($this->adminOptionsName);
            $options = get_option($this->widgetOptionsName);

            $oauth_removed = get_option('aweber_webform_oauth_removed');
            $oauth_id = get_option('aweber_webform_oauth_id');
            // OAuth2 options.
            $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
            $authorize_success = $changes_saved = False;
            $button_value = 'Connect';
            $error = $incorrect_oauth_id = null;
            $list = $account_id = $account = null;

            // Check to see if they removed the connection
            $authorization_removed = False;
            $explicit_disconnect = ($oauth_removed == 'TRUE');
            $reauth_requested = isset($_GET['reauth'], $_GET['_wpnonce'])
                && $_GET['reauth'] === 'true'
                && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'aweber_reauth');
            if ($explicit_disconnect || $reauth_requested) {
                $authorization_removed = True;
            }

            if ($authorization_removed) {
                if ($explicit_disconnect) {
                    // Remove Connection: also stop loading the site script.
                    $this->disconnect();
                } else {
                    // Reauthorize after a token error: keep the site script.
                    $this->deauthorize();
                }
                $pluginAdminOptions = get_option($this->adminOptionsName);
                $options = get_option($this->widgetOptionsName);
                // As the connection is disconnected. empty the token values.
                $oauth2TokensOptions = null;
                $error = null;
                // Remove Connection posts the whole settings form; do not save it.
                update_option('aweber_option_submitted', 'FALSE');
            } else if ($oauth_id && !$this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
                // Not connected to AWeber. Get the AWeber OAuth2 connection
                $oauth2TokensOptions = $this->generateAccessToken($oauth_id);
                if (isset($oauth2TokensOptions['error'])) {
                    // Check the error is because of the In-correct authorization code was entered.
                    if ($oauth2TokensOptions['status'] == '400') {
                        $incorrect_oauth_id = True;
                        update_option('aweber_webform_oauth_id', '');
                    } else {
                        $this->displayCustomErrorMessages($oauth2TokensOptions['status'], $oauth2TokensOptions['error']);
                        $this->deauthorize();
                    }
                }
            }

            // Then it means, connection to the AWeber Exists,
            if ($this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
                try {
                    $aweber = $this->getAWeberAPI();
                    // Get the active OAuth1 or OAuth2 connection.
                    if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                        $account = $aweber->getAccount();
                    } else {
                        $account = $aweber->getAccount(
                            $pluginAdminOptions['access_key'], $pluginAdminOptions['access_secret']);
                    }

                    // All the AWeber lists.
                    $lists = $account->lists;
                } catch (AWeberWebformPluginAlias\AWeberException $exc) {
                    // Exception raised while getting the AWeber account.
                    $this->handleOAuth2Exception($exc);
                    $account = null;
                }
                if ($account) {
                    $authorize_success = True;
                    $button_value = 'Remove Connection';

                    // Store the account_id.
                    $account_id = $account->id;
                    // Form script: auto-enabled the moment a connection succeeds (no manual toggle anymore).
                    $options = $this->ensureAnalyticsAutoEnabled($options, $account);
                }
            }
            if (!$account) {
                // No connection exits, So get an OAuth2 authorization URL.
                $aweber = $this->getAWeberOAuth2API();
                // Generate the Authorization URL
                $authorizeUrl = $aweber->getAuthorizeUrl();
            }

            $script_active = ($options['aweber_add_analytics_checkbox'] === 'ON' && !empty($options['aweber_analytics_src']));
            $tracking_preference = $this->getAnalyticsTrackingPreference();
            $tracking_active = $script_active && $tracking_preference == 'ON';
        ?>

        <div class="aweber-body-wrapper aweber-settings-body-wrapper">
            <div class="aweber-body">

                <?php if (!$authorize_success && !$error): ?>
                    <!-- One connection does it all -->
                    <div class="aweber-card aweber-connect-card">
                        <div class="aweber-connect-brand">
                            <img src="<?php echo esc_url(plugins_url('../AWeber_brandmark.svg', __FILE__)); ?>" alt="" class="aweber-connect-brandmark" />
                        </div>
                        <?php if (!empty(get_option('aweber_oauth_error'))): ?>
                            <h1>Reconnect to AWeber</h1>
                            <label class="reauthorize-font">Please click here to reauthorize your account:</label><br/><br/>
                            <a class="aweber-btn aweber-btn-primary" type="button" href="<?php echo esc_url($this->getReauthUrl()); ?>">Reauthorize</a>
                        <?php else: ?>
                            <h1>One connection does it all</h1>
                            <?php
                                if ($authorization_removed):
                                    $this->add_alert_message_html('positive', 'You have successfully disconnected from your AWeber account.');
                                endif;
                            ?>
                            <p>Connecting installs your form script on every page and unlocks the optional extras below. That's the only step.</p>

                            <div class="aweber-connect-actions">
                                <a type="button" target="_blank" href="<?php echo esc_attr($authorizeUrl) ?>" class="aweber-btn aweber-btn-primary">Connect AWeber</a>
                                <a target="_blank" href="https://aweber.com/order.htm?source=wordpressplugin">Start free &mdash; no account yet</a>
                            </div>

                            <div class="aweber-connect-paste">
                                <label for="aweber-webform-oauth-id-input">Paste in the authorization code from that page:</label>
                                <?php if ($incorrect_oauth_id): ?>
                                    <input type="text" id="aweber-webform-oauth-id-input" name="aweber_webform_oauth_id" class="aweber-form-text" value="<?php echo esc_attr($oauth_id) ?>" />
                                    <span class="aweber-error-message">An incorrect authorization code was entered.</span>
                                <?php else: ?>
                                    <input type="text" id="aweber-webform-oauth-id-input" name="aweber_webform_oauth_id" class="aweber-form-text" placeholder="Paste authorization code here" />
                                <?php endif; ?>
                                <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr(admin_url('admin.php?page=aweber.php')); ?>" />
                                <input type="submit" id="aweber-settings-button" class="aweber-btn aweber-btn-primary" value="Finish" />
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($error): ?>
                    <br><br>
                <?php endif; ?>

                <?php if ($authorize_success): ?>
                            <?php
                                $aweber_check_svg = '<svg width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="#248752" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>';
                            ?>

                            <!-- You're all set -->
                            <div class="aweber-card aweber-all-set-card">
                                <div class="aweber-all-set-header">
                                    <span class="aweber-all-set-check"><?php echo sprintf($aweber_check_svg, 22, 22); ?></span>
                                    <div class="aweber-all-set-text">
                                        <h1>You&#8217;re all set</h1>
                                        <p>Your forms can now appear anywhere on this site.</p>
                                    </div>
                                    <div class="aweber-all-set-account">
                                        <p class="aweber-all-set-account-label"><?php echo esc_html($this->getAccountLabel($account)); ?></p>
                                        <a href="javascript:void(0)" class="aweber-disconnect-link aweber-remove-connection-link">Disconnect</a>
                                    </div>
                                </div>

                                <div class="aweber-status-rows">
                                    <div class="aweber-status-row">
                                        <span class="aweber-status-row-check"><?php echo sprintf($aweber_check_svg, 18, 18); ?></span>
                                        <div class="aweber-status-row-text">
                                            <h3>Form script active on every page</h3>
                                            <p>Added automatically &mdash; remove it anytime by disconnecting.</p>
                                        </div>
                                        <span class="aweber-status-badge <?php echo $script_active ? 'aweber-status-connected' : 'aweber-status-waiting'; ?>">
                                            <span class="aweber-status-dot" aria-hidden="true"></span>
                                            <?php echo $script_active ? 'Active' : 'Waiting'; ?>
                                        </span>
                                    </div>
                                    <div class="aweber-status-row">
                                        <span class="aweber-status-row-check"><?php echo sprintf($aweber_check_svg, 18, 18); ?></span>
                                        <div class="aweber-status-row-text">
                                            <h3>Analytics tracking</h3>
                                            <p>Included in the script &mdash; see form views and signups in your AWeber reports.</p>
                                        </div>
                                        <span class="aweber-status-badge <?php echo $tracking_active ? 'aweber-status-connected' : 'aweber-status-waiting'; ?>">
                                            <span class="aweber-status-dot" aria-hidden="true"></span>
                                            <?php echo $tracking_active ? 'Active' : 'Waiting'; ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- ?hello_aweber preview mode, handled entirely by the AWeber form script itself.
                                     Collapsed by default once already confirmed active, so this doesn't take up
                                     the same space on every single visit - only when there's something to check. -->
                                <details class="aweber-info-callout"<?php echo $script_active ? '' : ' open'; ?>>
                                    <summary>
                                        <span class="aweber-info-icon" aria-hidden="true">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#246be8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        </span>
                                        <span class="aweber-verify-summary-text">
                                            <span class="aweber-section-title">Verify it&#8217;s working</span>
                                            <span class="aweber-section-status"><?php echo $script_active ? 'Confirmed active — check again anytime' : 'Recommended before you finish'; ?></span>
                                        </span>
                                        <svg class="aweber-chevron-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6e6e8d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </summary>
                                    <div>
                                        <p>Click below to open your site in a new tab. If you see the AWeber Status panel, you&#8217;re all set! If not,
                                            <a href="https://docs.aweber.com/sign-up-forms/why-isn-t-my-ai-sign-up-form-showing-on-my-website-after-installing-aweber-s-javascript-snippet" target="_blank" rel="noopener">here&#8217;s how to troubleshoot<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="aweber-external-link-icon" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a>.
                                        </p>
                                        <a href="<?php echo esc_url(add_query_arg('hello_aweber', '', home_url('/'))); ?>" target="_blank" rel="noopener" class="aweber-btn aweber-btn-primary aweber-verify-btn">Open my site</a>
                                        <img src="https://assets.aweber-static.com/apps/universal-builder/e9a2c6cf9141380be643.png" alt="Example of the AWeber Status panel confirming the snippet is working" class="aweber-verify-preview" />
                                    </div>
                                </details>
                            </div>

                            <!-- Analytics event tracking - suppresses universal-script's analytics
                                 plugin via ?analytics=off on its own script src when off (CC-11077),
                                 entirely client-side, no account-level API write involved. -->
                            <div class="aweber-card">
                                <div class="aweber-card-toggle-row">
                                    <div class="aweber-card-toggle-text">
                                        <h3 id="aweber-universal-script-tracking-label">Analytics event tracking</h3>
                                        <p>Track page views and form events to see stats in your AWeber reports.</p>
                                    </div>
                                    <label class="aweber-switch" for="aweber-universal-script-tracking-checkbox">
                                        <input type="checkbox" id="aweber-universal-script-tracking-checkbox" aria-labelledby="aweber-universal-script-tracking-label"
                                            data-saved-value="<?php echo esc_attr($tracking_preference); ?>"
                                            <?php echo $tracking_preference == 'ON' ? 'checked' : ''; ?>>
                                        <span class="aweber-switch-slider" aria-hidden="true"></span>
                                    </label>
                                </div>
                                <p class="submit aweber-save-row">
                                    <button type="button" id="aweber-universal-script-save-button" class="aweber-btn aweber-btn-success aweber-btn-save" disabled>Save changes</button>
                                </p>
                            </div>

                            <!-- Oauth Status field - still needed here for the Disconnect flow -->
                            <input type="hidden" id="aweber-settings-hidden-value" name="aweber_webform_oauth_removed" value="TRUE" />
                <?php endif; ?>

                <!-- System info - collapsed by default (diagnostics, not a setting), but styled
                     as a full-width card row so it stays noticeable rather than a buried link -->
                <details class="aweber-system-info-disclosure">
                    <summary class="aweber-card aweber-system-info-summary">
                        <span class="aweber-section-title">System info</span>
                        <span class="aweber-section-status">Host checks, versions, cache</span>
                        <svg class="aweber-chevron-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6e6e8d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </summary>
                    <div class="aweber-card aweber-system-info-body">
                        <?php
                            $this->add_alert_message_html('positive', '', 'aweber-hide');
                            $this->add_alert_message_html('negative', '', 'aweber-hide');
                        ?>
                        <?php
                            /**
                             * Host Mismatch Detection
                             *
                             * Detects and warns about domain mismatch between the current HTTP request
                             * host and WordPress URL configuration. This is a common issue with staging
                             * sites where the database was copied from production but the URLs weren't
                             * updated, causing landing page URLs to display incorrectly.
                             *
                             * The comparison normalizes hosts by:
                             * - Stripping port numbers from HTTP_HOST (e.g., "example.com:8080" -> "example.com")
                             * - Converting to lowercase for case-insensitive comparison
                             *
                             * @var string $raw_http_host    Raw HTTP_HOST from server, sanitized
                             * @var string $current_host     Normalized current request hostname
                             * @var string $configured_home_host Normalized WordPress Home URL hostname
                             * @var string $configured_site_host Normalized WordPress Site URL hostname
                             * @var bool   $home_mismatch    True if current host differs from Home URL host
                             * @var bool   $site_mismatch    True if current host differs from Site URL host
                             */
                            $raw_http_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
                            $current_host = $raw_http_host ? wp_parse_url('http://' . $raw_http_host, PHP_URL_HOST) : '';
                            $configured_home_host = function_exists('get_home_url') ? wp_parse_url(get_home_url(), PHP_URL_HOST) : '';
                            $configured_site_host = function_exists('get_site_url') ? wp_parse_url(get_site_url(), PHP_URL_HOST) : '';

                            // Lowercase all hosts for case-insensitive comparison
                            $current_host = $current_host ? strtolower($current_host) : '';
                            $configured_home_host = $configured_home_host ? strtolower($configured_home_host) : '';
                            $configured_site_host = $configured_site_host ? strtolower($configured_site_host) : '';

                            // Check if current host differs from either the home URL or site URL host
                            $home_mismatch = $current_host && $configured_home_host && $current_host !== $configured_home_host;
                            $site_mismatch = $current_host && $configured_site_host && $current_host !== $configured_site_host;

                            if ($home_mismatch || $site_mismatch):
                        ?>
                            <div class="aweber-alert-msg negative" role="alert" aria-live="polite">
                                <strong>URL Mismatch Detected:</strong> You are accessing this site from
                                <strong><?php echo esc_html($current_host); ?></strong>, but WordPress is configured to use
                                <strong><?php echo esc_html($configured_home_host); ?></strong> (Home URL)<?php if ($configured_site_host !== $configured_home_host): ?> and <strong><?php echo esc_html($configured_site_host); ?></strong> (Site URL)<?php endif; ?>.
                                This may cause landing page URLs to display incorrectly.
                                To fix this, update your WordPress Address and Site Address in
                                <a href="<?php echo esc_url(admin_url('options-general.php')); ?>">Settings &gt; General</a>
                                or in your wp-config.php file.
                            </div>
                        <?php endif; ?>
                        <table>
                            <tr>
                                <td><b>Home URL:</b></td>
                                <td><?php
                                    if (function_exists('get_home_url')):
                                        echo esc_html(get_home_url());
                                    else:
                                        echo '-';
                                    endif;
                                    ?>
                                </td>
                            </tr>

                            <tr>
                                <td><b>Site URL:</b></td>
                                <td><?php
                                    if (function_exists('get_site_url')):
                                        echo esc_html(get_site_url());
                                    else:
                                        echo '-';
                                    endif;
                                    ?>
                                </td>
                            </tr>

                            <tr>
                                <?php global $wp_version; ?>
                                <td><b>WordPress Version:</b></td>
                                <td><?php echo isset($wp_version) ? esc_html($wp_version) : '-' ?></td>
                            </tr>

                            <tr>
                                <td><b>PHP Version:</b></td>
                                <td><?php 
                                    if (function_exists('phpversion')):
                                        echo esc_html(phpversion());
                                    else:
                                        echo '-';
                                    endif;
                                    ?>
                                </td>
                            </tr>

                            <tr>
                                <td><b>AWeber Account ID:</b></td>
                                <td><?php echo isset($account_id) ? esc_html($account_id) : 'Not connected to AWeber' ?></td>
                            </tr>

                            <?php 
                                $plugin_path = join(DIRECTORY_SEPARATOR, array(dirname(__FILE__), '..', 'aweber.php'));
                                $plugin_data = get_plugin_data($plugin_path);
                                $plugin_version = $plugin_data['Version'];
                            ?>
                            <tr>
                                <td><b>AWeber Plugin Version:</b></td>
                                <td><?php echo esc_html($plugin_version); ?></td>
                            </tr>

                            <tr>
                                <td><b>Remote IP Address:</b></td>
                                <td><?php echo isset($_SERVER['REMOTE_ADDR']) ? esc_html($_SERVER['REMOTE_ADDR']) : '-' ?></td>
                            </tr>

                            <tr>
                                <td><b>X Forwarded For IPs:</b></td>
                                <td><?php echo isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? esc_html($_SERVER['HTTP_X_FORWARDED_FOR']) : '-' ?></td>
                            </tr>

                            <tr>
                                <td><b>X Real IP:</b></td>
                                <td><?php echo isset($_SERVER['HTTP_X_REAL_IP']) ? esc_html($_SERVER['HTTP_X_REAL_IP']) : '-' ?></td>
                            </tr>
                        </table>

                        <p class="aweber-field-help">If you edited a form or its content in AWeber and don't see the change on your site yet, this plugin may be showing a saved copy from before your edit. Reload cache to fetch the latest version.</p>

                        <button class="aweber-btn aweber-btn-primary" type="button" data-widget-name="<?php echo esc_attr($this->widgetOptionsName) ?>" id="aweber-webform-reload-cache">Reload cache</button>
                    </div>
                </details>

            </div>
        </div>

        <div class="aweber-modal" id="show-remove-connection">
            <div class="aweber-modal-content aweber-modal-md">
                <div class="aweber-modal-header">
                    <h1>Disconnect from AWeber</h1>
                </div>
                <div class="aweber-modal-body">
                    <p>Are you sure you would like to disconnect from your AWeber account?</p>
                </div>
                <div class="aweber-modal-footer">
                    <button type="button" class="aweber-btn aweber-btn-plain aweber-dismiss-modal">Cancel</button>
                    <button class="aweber-btn aweber-btn-danger">Remove</button>
                </div>
            </div>
        </div>

        <input type="hidden" name="action" value="update" />        
        <input type="hidden" name="page_options" value="aweber_webform_oauth_id" />
    </form>

    <?php if ($authorization_removed or $authorize_success): ?>
        <script type="text/javascript" >
            jQuery.noConflict();
            jQuery(".aweber-admin-notice").hide();
        </script>
    <?php endif ?>
</div>
