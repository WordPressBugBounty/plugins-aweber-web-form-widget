<?php
namespace AWeberWebFormPluginNamespace;

/**
    * AWeber Web Form Plugin object
    *
    * Main wordpress interface for integrating your AWeber Web Forms into
    * your blog.
    */
class AWeberWebformPlugin {
    var $adminOptionsName = 'AWeberWebformPluginAdminOptions';
    var $widgetOptionsName = 'AWeberWebformPluginWidgetOptions';
    var $oauthOptionsName = 'AWeberWebformOauth';
    var $oauth2AuthorizedOptions = 'AWeberOAuth2AuthorizeOptions';
    var $oauth2TokensOptions = 'AWeberOauth2TokensOptions';
    var $messages = array();
    private $persistFormSnippets = true;

    /**
        * Constructor
        */
    function __construct() {
        $aweber_settings_url = admin_url('admin.php?page=aweber.php');
        
        $this->messages['auth_required'] = 'AWeber Sign Up Form requires authentication. You will need you to update your <a href="' . $aweber_settings_url . '">settings</a> in order to continue to use AWeber Sign Up Form.';
        $this->messages['auth_error'] = 'AWeber Sign Up Form authentication failed.  Please verify the <a href="' . $aweber_settings_url . '">settings</a> to continue to use AWeber Sign Up Form.';
        $this->messages['auth_failed'] = '<div id="aweber_auth_failed" class="error">AWeber Sign Up Form authentication failed, <a href="' . $aweber_settings_url . '">please reconnect</a>.';
        $this->messages['signup_text_too_short'] = '<div id="aweber_signup_text_too_long" class="error">The subscriber label was too short. Please make sure it is at least 7 characters.</div>';
        $this->messages['no_list_selected'] = '<div id="aweber_no_list_selected" class="error">Your changes were not saved, as no list was selected.</div>';
        $this->messages['temp_error'] = '<div id="aweber_temp_error" class="error">Unable to connect to AWeber\'s API.  Please refresh the page, or <a href="' . admin_url('admin.php?page=aweber.php&reauth=true') . '">attempt to reauthorize.</a></div>';

        $this->ensure_defaults();
    }

    /**
        * Plugin initializer
        *
        * Main plugin initialization hook.
        * @return void
        */
    function init() {
    }

    function ensure_defaults() {
        $pluginAdminOptions = get_option($this->adminOptionsName);
        update_option('AWeberWebformPluginAdminOptions', array(
            'consumer_key'    => isset($pluginAdminOptions['consumer_key']) ? $pluginAdminOptions['consumer_key'] : NULL,
            'consumer_secret' => isset($pluginAdminOptions['consumer_secret']) ? $pluginAdminOptions['consumer_secret'] : NULL,
            'access_key'      => isset($pluginAdminOptions['access_key']) ? $pluginAdminOptions['access_key'] : NULL,
            'access_secret'   => isset($pluginAdminOptions['access_secret']) ? $pluginAdminOptions['access_secret'] : NULL,
        ));
        $options = get_option($this->widgetOptionsName, array());
        $keys = array(
            'list',
            'webform',
            'form_snippet',
            'selected_signup_form_list_id',
            'selected_landing_page_list_id',
            'selected_split_test_form_list_id',
        );
        foreach ($keys as $key) {
            $options[$key] = isset($options[$key]) ? $options[$key] : '';
        }
        $keys = array(
            'create_subscriber_comment_checkbox' => 'ON',
            'create_subscriber_registration_checkbox' => 'ON',
            'aweber_comment_subscriber_text' => "Sign up to our newsletter!",
            'aweber_register_subscriber_text' => "Sign up to our newsletter!",
            'aweber_register_subscriber_listid' => null,
            'aweber_comment_subscriber_listid'  => null,
            'aweber_register_subscriber_tags'   => '',
            'aweber_comment_subscriber_tags'    => '',
            'aweber_add_analytics_checkbox' => 'OFF',
            'aweber_analytics_src'  => null,
            'create_sub_comment_ids' => array(),
            // Read by loadAWeberPluginScripts() to suppress universal-script's
            // analytics plugin (via ?analytics=off on its own src, per CC-11077)
            // when off. Kept separate from aweber_add_analytics_checkbox, which
            // is about the form script itself and is auto-managed by
            // ensureAnalyticsAutoEnabled().
            'aweber_universal_script_tracking_enabled' => 'ON',
        );
        foreach ($keys as $key => $value) {
            if (!isset($options[$key]) or ($options[$key] == null))
                $options[$key] = $value;
        }

        /* Delete OLD Keys: Code will be executed, only if the create_subscriber_signup_text key is set.  */
        if (isset($options['create_subscriber_signup_text'])):
            $options['aweber_comment_subscriber_text']  = $options['create_subscriber_signup_text'];
            $options['aweber_register_subscriber_text'] = $options['create_subscriber_signup_text'];

            $options['aweber_register_subscriber_listid'] = $options['list_id_create_subscriber'];
            $options['aweber_comment_subscriber_listid']  = $options['list_id_create_subscriber'];

            unset($options['create_subscriber_signup_text']);
            unset($options['list_id_create_subscriber']);

            delete_option('aweber_signup_text_value');
            update_option('aweber_webform_oauth_removed', 'FALSE');
        endif;

        /* Remove web push data left by versions before the web push removal. get_option is cached, so this adds no query per request. */
        if (isset($options['aweber_web_push_listid'])):
            unset($options['aweber_web_push_listid']);
        endif;
        foreach (array('AWeberWebPushNotificationOptions', 'aweber_web_push_listid', 'aweber_web_push_option_submitted') as $webPushOption):
            if (false !== get_option($webPushOption)):
                delete_option($webPushOption);
            endif;
        endforeach;
        update_option($this->widgetOptionsName, $options);
    }

    // Create the function to output the contents of our Dashboard Widget

    function aweber_dashboard_widget_function() {
        $this->aweber_wp_dashboard_cached_rss_widget('aweber_dashboard_widget', 'wp_dashboard_rss_output');
        $pluginAdminOptions = get_option($this->adminOptionsName);
        $options = get_option($this->widgetOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

        // Fetch Aweber account, using OAuth1 or OAuth2.
        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (!isset($response['account'])) {
            echo esc_html($response['message']);
        } else {
            // Get AWeber account reference.
            $account = $response['account'];

            /*  Subscribers after leaving a comment.  */
            try {
                if (is_numeric($options['aweber_comment_subscriber_listid'])) {
                    $list = $account->loadFromUrl('/accounts/' . $account->id . '/lists/' . $options['aweber_comment_subscriber_listid']);
                ?>
                <ul>
                    <li>
                        <strong>List name: </strong><?php echo esc_html($list->name); ?><br>
                    </li>
                    <li>
                        <strong>Subscribed today to this list: </strong><?php echo esc_html($list->total_subscribers_subscribed_today); ?><br>
                    </li>
                    <li>
                        <strong>Subscribed yesterday to this list: </strong><?php echo esc_html($list->total_subscribers_subscribed_yesterday); ?><br>
                    </li>
                    <li>
                        <strong>Total subscribers on this list: </strong><?php echo esc_html($list->total_subscribed_subscribers); ?><br>
                    </li>
                </ul>
                <?php
                }
            } catch (AWeberAPIException $exc) {
                #List ID was not in this account
                if ($exc->type === 'NotFoundError') {
                    $options = get_option($this->widgetOptionsName);
                    $options['aweber_comment_subscriber_listid'] = null;
                    update_option($this->widgetOptionsName, $options);
                }
            }

            /*  Subscribers when register to the blog.  */
            try {
                if (is_numeric($options['aweber_register_subscriber_listid'])) {
                    $list = $account->loadFromUrl('/accounts/' . $account->id . '/lists/' . $options['aweber_register_subscriber_listid']);
                ?>
                <ul>
                    <li>
                        <strong>List name: </strong><?php echo esc_html($list->name); ?><br>
                    </li>
                    <li>
                        <strong>Subscribed today to this list: </strong><?php echo esc_html($list->total_subscribers_subscribed_today); ?><br>
                    </li>
                    <li>
                        <strong>Subscribed yesterday to this list: </strong><?php echo esc_html($list->total_subscribers_subscribed_yesterday); ?><br>
                    </li>
                    <li>
                        <strong>Total subscribers on this list: </strong><?php echo esc_html($list->total_subscribed_subscribers); ?><br>
                    </li>
                </ul>
                <?php
                }
            } catch (AWeberAPIException $exc) {
                #List ID was not in this account
                if ($exc->type === 'NotFoundError') {
                    $options = get_option($this->widgetOptionsName);
                    $options['aweber_register_subscriber_listid'] = null;
                    update_option($this->widgetOptionsName, $options);
                }
            }
        }

        # Display AWeber Footer content
        echo '<div class="aweber-dashboard-footer">
                <ul>
                    <li class="e-overview__blog">
                        <a href="https://blog.aweber.com/" target="_blank">
                            Blog <span aria-hidden="true" class="dashicons dashicons-external"></span>
                        </a>
                    </li>
                    <li class="e-overview__help">
                        <a href="https://docs.aweber.com/" target="_blank">
                            Help <span aria-hidden="true" class="dashicons dashicons-external"></span>
                        </a>
                    </li>
                    <li class="e-overview__help">
                        <a href="https://www.aweber.com/" target="_blank">
                            Home page <span aria-hidden="true" class="dashicons dashicons-external"></span>
                        </a>
                    </li>
                </ul>
            </div>';
    }
    /* Copied from WP code
    /  Modified to remove doing_AJAX global
    */
    function aweber_wp_dashboard_cached_rss_widget( $widget_id, $callback, $check_urls = array() ) {
        # Get AWeber Widget options.
        $widgets = get_option( 'dashboard_widget_options' );
        # Display the AWeber Dashboard Header. Icon and version
        echo wp_kses_post('<div class="aweber-dashboard-header">
                <div class="aw-logo">
                    <img style="width: 100%" src="'.$widgets['aweber_dashboard_widget']['logo'].'" />
                </div>
                <div class="aw-versions">
                    <span>AWeber for WordPress ' . $widgets['aweber_dashboard_widget']['version'] . '</span>
                </div>
            </div>');

        $loading = '<p class="widget-loading hide-if-no-js">' . __( 'Loading&#8230;', 'aweber-web-form-widget' ) . '</p><p class="hide-if-js">' . __( 'This widget requires JavaScript.', 'aweber-web-form-widget' ) . '</p>';
        if ( empty($check_urls) ) {
            if ( empty($widgets[$widget_id]['url']) ) {
                echo wp_kses_post($loading);
                return false;
            }
        }
        # Display the AWeber Feed Header
        echo '<div class="aweber-dashboard-feed"><h3>News &amp; Updates</h3></div>';
        $cache_key = 'dash_' . md5( $widget_id );
        if ( false !== ( $output = get_transient( $cache_key ) ) ) {
            echo wp_kses_post($output);
            return true;
        }
        if ( $callback && is_callable( $callback ) ) {
            ob_start();
            call_user_func_array( $callback, array($widget_id) );
            set_transient( $cache_key, ob_get_flush(), 43200); // Default lifetime in cache of 12 hours (same as the feeds)
        }
        return true;
    }

    // Create the function use in the action hook
    function aweber_add_dashboard_widgets() {
        $widget_options = get_option('dashboard_widget_options');
        if (!isset($widget_options['aweber_dashboard_widget'])) {
            $widget_options = array('aweber_dashboard_widget' => array(
                'items' => 2,
                'show_summary' => 1,
                'show_author' => 0,
                'show_date' => 1,
            ));
        }
        $widget_options['aweber_dashboard_widget']['link'] = apply_filters('aweber_dashboard_widget_link', __('https://www.aweber.com/blog/', 'aweber-web-form-widget'));
        $widget_options['aweber_dashboard_widget']['url'] = apply_filters('aweber_dashboard_widget_url', __('https://www.aweber.com/blog/feed', 'aweber-web-form-widget'));
        $widget_options['aweber_dashboard_widget']['title'] = apply_filters('aweber_dashboard_widget_title', __('AWeber Overview', 'aweber-web-form-widget'));
        $plugin_path = join(DIRECTORY_SEPARATOR, array(dirname(__FILE__), '..', 'aweber.php'));
        $widget_options['aweber_dashboard_widget']['version'] = 'v' . get_plugin_data($plugin_path)['Version'];
        $widget_options['aweber_dashboard_widget']['logo'] = plugin_dir_url(__FILE__) . '../AWeber_brandmark.svg';

        update_option('dashboard_widget_options', $widget_options);

        wp_add_dashboard_widget('aweber_dashboard_widget', $widget_options['aweber_dashboard_widget']['title'], array($this, 'aweber_dashboard_widget_function'), array($this, 'aweber_dashboard_widget_control'));
        // Globalize the metaboxes array, this holds all the widgets for wp-admin

        global $wp_meta_boxes;

        // Get the regular dashboard widgets array
        // (which has our new widget already but at the end)

        $normal_dashboard = $wp_meta_boxes['dashboard']['normal']['core'];

        // Backup and delete our new dashbaord widget from the end of the array

        $example_widget_backup = array('aweber_dashboard_widget' => $normal_dashboard['aweber_dashboard_widget']);
        unset($normal_dashboard['aweber_dashboard_widget']);

        // Merge the two arrays together so our widget is at the beginning

        $sorted_dashboard = array_merge($example_widget_backup, $normal_dashboard);

        // Save the sorted array back into the original metaboxes

        $wp_meta_boxes['dashboard']['normal']['core'] = $sorted_dashboard;
    }

    function aweber_dashboard_widget_control() {
        wp_dashboard_rss_control( 'aweber_dashboard_widget' );
    }

    function add_register_checkbox() {
        $this->add_checkbox('aweber_register_subscriber_text');
    }

    function add_comment_checkbox() {
        $this->add_checkbox('aweber_comment_subscriber_text');
    }

    function add_checkbox($key) {
        $options = get_option($this->widgetOptionsName);
        ?>
        <p>
        <input value="1" id="aweber_checkbox" type="checkbox" style="width:inherit;" name="aweber_signup_checkbox"/>
            <label for="aweber_checkbox">
            <?php echo esc_html($options[$key]); ?>
            </label>
        </p>
        </br>
        <?php
    }

    /**
     * Explicit Disconnect (Remove Connection) action.
     *
     * Removes the site script (Universal Script / analytics), clears the
     * API connection and consumes the one-time 'TRUE' removal marker.
     * Only the explicit Remove Connection action may call this.
     *
     * @return void
     */
    public function disconnect()
    {
        $this->removeSiteScript();
        $this->deauthorize();
        delete_option('aweber_webform_oauth_removed');
    }

    /**
     * Nonced URL for the Reauthorize link on the settings page.
     *
     * @return string
     */
    public function getReauthUrl()
    {
        return wp_nonce_url(admin_url('admin.php?page=aweber.php&reauth=true'), 'aweber_reauth');
    }

    /**
     * Stop loading the site script (Universal Script / analytics) on the
     * front end. Legacy DND form snippets are not touched.
     *
     * @return void
     */
    public function removeSiteScript()
    {
        $options = get_option($this->widgetOptionsName);
        if (!is_array($options)) {
            $options = array();
        }
        $options['aweber_analytics_src'] = null;
        $options['aweber_add_analytics_checkbox'] = 'OFF';
        update_option($this->widgetOptionsName, $options);
    }

    /**
     * Clear the AWeber API connection (tokens, list ids).
     *
     * Runs on explicit Disconnect and on automatic token error paths
     * (refresh failure, UnauthorizedError, OAuth exceptions, reauth).
     * It must NOT change the site script, so a token problem never removes
     * the Universal Script. Use disconnect() for the explicit action.
     *
     * @return void
     */
    function deauthorize()
    {
        $admin_options = get_option($this->adminOptionsName);
        $admin_options = array(
            'consumer_key' => null,
            'consumer_secret' => null,
            'access_key' => null,
            'access_secret' => null,
        );
        update_option($this->adminOptionsName, $admin_options);
        $options = get_option($this->widgetOptionsName);
        $options['aweber_register_subscriber_listid'] = null;
        $options['aweber_comment_subscriber_listid'] = null;
        update_option($this->widgetOptionsName, $options);
        delete_option('aweber_webform_oauth_id');
        delete_option('aweber_oauth_error');
        $this->clearStaleLandingPageData();

        // Check if the OAuth2 tokens exists in the DB.
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        if (isset($oauth2TokensOptions['access_token'])) {
            // Revoke the OAuth2 tokens
            $this->revokeAccessToken();
        }
    }

    /**
        * Form script status - auto-enables the analytics/form script the moment a
        * connection succeeds, so the settings page can show it as a status rather
        * than a manual opt-in toggle.
        *
        * @return array Updated widget options
        */
    function ensureAnalyticsAutoEnabled($options, $account) {
        $src = $account ? $account->analytics_src : null;
        if ($options['aweber_add_analytics_checkbox'] !== 'ON' && $this->isUpgradeFromBefore740()
            && get_option('aweber_universal_script_tracking_enabled') === false) {
            // Sites that had analytics off before 7.4.0 keep it off when the form script turns on.
            update_option('aweber_universal_script_tracking_enabled', 'OFF');
        }
        if ($options['aweber_add_analytics_checkbox'] !== 'ON' || $options['aweber_analytics_src'] !== $src) {
            $options['aweber_add_analytics_checkbox'] = 'ON';
            $options['aweber_analytics_src'] = $src;
            update_option($this->widgetOptionsName, $options);
        }
        return $options;
    }

    /**
        * True until version migrations have run on a site that existed before
        * 7.4.0. maybeRunVersionMigrations() marks fresh installs on their first
        * admin request, before any connection exists.
        * @return bool
        */
    private function isUpgradeFromBefore740() {
        $migrated = get_option('aweber_plugin_migrated_version');
        return !$migrated || version_compare(ltrim((string) $migrated, 'v'), '7.4.0', '<');
    }

    /**
        * Runs once per plugin version (see the admin_init hook in aweber.php) so
        * already-connected sites pick up fixes to stored options - e.g. the
        * aweber_analytics_src correction in ensureAnalyticsAutoEnabled() - on
        * update, without requiring an admin to visit the Settings page first.
        * @return void
        */
    function maybeRunVersionMigrations() {
        if (get_option('aweber_plugin_migrated_version') === AWEBER_PLUGIN_VERSION) {
            return;
        }
        // admin_init also fires for admin-ajax; never block those on the API,
        // and back off after a failed attempt so an outage cannot stall wp-admin.
        if (wp_doing_ajax() || get_transient('aweber_plugin_migration_backoff') !== false) {
            return;
        }

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        if ($this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
            try {
                $aweber = $this->getAWeberAPI();
                if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                    $account = $aweber->getAccount();
                } else {
                    $account = $aweber->getAccount(
                        $pluginAdminOptions['access_key'], $pluginAdminOptions['access_secret']);
                }
                $options = get_option($this->widgetOptionsName);
                $this->ensureAnalyticsAutoEnabled($options, $account);
            } catch (\Exception $exc) {
                // Leave the version unmarked so this retries after the backoff.
                set_transient('aweber_plugin_migration_backoff', time(), 15 * MINUTE_IN_SECONDS);
                return;
            }
        }

        update_option('aweber_plugin_migrated_version', AWEBER_PLUGIN_VERSION);
    }

    /**
        * Best-effort display label for a connected AWeber account.
        * The account.read response's real field is "company" (verified directly
        * against GET /1.0/accounts/{id} - not "company_name" as originally
        * guessed here, which never matched). A couple of unverified alternates
        * are kept as harmless fallbacks via attrs() (safe - AWeberEntry::__get()
        * throws for genuinely unknown keys) before falling back to the account ID.
        * @return string
        */
    function getAccountLabel($account) {
        $attrs = $account->attrs();
        foreach (array('company', 'company_name', 'name', 'business_name') as $candidate) {
            if (!empty($attrs[$candidate])) {
                return $attrs[$candidate];
            }
        }
        return $account->id;
    }

    function create_subscriber($email, $ip, $list_id, $name, $tags, $custom_fields = null)
    {
        /*
        FILTER_VALIDATE_IP: Checks If ip is valid.
        FILTER_FLAG_NO_RES_RANGE: Fails validation for reserved IPv4 ranges.
        FILTER_FLAG_NO_PRIV_RANGE: Fails validation for private IPv4 ranges.
        */
        $ip = filter_var($ip, FILTER_VALIDATE_IP, (FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE));
        // Get the Tags for the subscriber. Return Empty array, if no tags.
        $tags = empty($tags) ? array() : explode(',', $tags);
        $tags = array_map('trim', $tags);
        $tags = json_encode($tags);
        $admin_options = get_option($this->adminOptionsName);
        $subscriber = array(
            'email' => $email,
            'tags'  => $tags,
            'update_existing'  => 'true',
            'name' => $name,
            'ad_tracking' => 'Wordpress'
        );
        if (!empty($custom_fields)) {
            $subscriber['custom_fields'] = $custom_fields;
        }
        if (!empty($ip)) {
            $subscriber['ip_address'] = $ip;
        }

        try {
            $aweber = $this->getAWeberAPI();
            // Get the active OAuth1 or OAuth2 connection.
            if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                $account = $aweber->getAccount();
            } else {
                $account = $aweber->getAccount(
                    $admin_options['access_key'], $admin_options['access_secret']);
            }
            return $account->create_subscriber($list_id, $subscriber);
        } catch (AWeberAPIException $exc){
            #List ID was not in this account
            if ($exc->type === 'NotFoundError') {
                $options = get_option($this->widgetOptionsName);
                $options['list_id_create_subscriber'] = null;
                if ($list_id == $options['aweber_register_subscriber_listid']) {
                    $options['aweber_register_subscriber_listid'] = null;
                }
                if ($list_id == $options['aweber_comment_subscriber_listid']) {
                    $options['aweber_comment_subscriber_listid'] = null;
                }
                update_option($this->widgetOptionsName, $options);
            }
            #Authorization is invalid
            if ($exc->type === 'UnauthorizedError')
                $this->deauthorize();
            
            // Logging the error in the Log file.
            error_log("Create Subscriber Error Occurred. Error Email: " . $email . " Type: " . $exc->type . " Message: " . $exc->message);
        } catch (\Exception $exc) {
            // Fail Silently and log the error in the Log file.
            $message = $exc->getMessage();
            $trace = var_export($exc->getTraceAsString(), true);

            error_log("Create Subscriber Error Occurred. Message: " . $message . " Trace: " . $trace);
        }
    }

    function comment_approved($comment)
    {
        $options = get_option($this->widgetOptionsName);
        $send_coi = $this->find_comment_id($comment->comment_ID);
        if ($send_coi) {
            $this->create_from_comment($comment);
        }
    }

    function find_comment_id($comment_id)
    {
        $options = get_option($this->widgetOptionsName);
        $index = array_search($comment_id, $options['create_sub_comment_ids']);
        if ($index !== false) {
            unset($options['create_sub_comment_ids'][$index]);
            #re-index the array
            $options['create_sub_comment_ids'] = array_values($options['create_sub_comment_ids']);
            update_option($this->widgetOptionsName, $options);
            return true;
        }
        else {
            return false;
        }
    }

    function comment_deleted($comment_id)
    {
        $this->find_comment_id($comment_id);
    }

    function create_from_comment($comment) {
        $options = get_option($this->widgetOptionsName);

        $email = $comment->comment_author_email;
        $name = $comment->comment_author;

        $sub = $this->create_subscriber($email, null, 
            $options['aweber_comment_subscriber_listid'], $name, 
            $options['aweber_comment_subscriber_tags']);
    }

    function grab_email_from_comment($comment_id, $comment = null)
    {
        if ($_POST['aweber_signup_checkbox'] != 1)
            return;

        $comment_id = (int) $comment_id;
        $comment = get_comment($comment_id);
        if(!$comment)
            return;

        $options = get_option($this->widgetOptionsName);

        if ($comment->comment_approved == 1)
            $this->create_from_comment($comment);
        else {
            if(count($options['create_sub_comment_ids']) >= 10000) {
                array_shift($options['create_sub_comment_ids']);
            }
            array_push($options['create_sub_comment_ids'], $comment->comment_ID);
            update_option($this->widgetOptionsName, $options);
        }
    }

    function get_request_ip()
    {
        if(array_key_exists('HTTP_X_REAL_IP', $_SERVER)) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }
        if(array_key_exists('HTTP_X_FORWARDED_FOR', $_SERVER)) {
            return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'], 2)[0]);
        }
        if(array_key_exists('REMOTE_ADDR', $_SERVER)) {
            return $_SERVER['REMOTE_ADDR'];
        }
        return null;
    }

    function grab_email_from_registration()
    {
        if ($_POST['aweber_signup_checkbox'] != 1)
            return;
        if(isset($_POST['user_email'])) {
            $email = $_POST['user_email'];
            $username = $_POST['user_login'];
            $ip = $this->get_request_ip();

            $options = get_option($this->widgetOptionsName);
            $sub = $this->create_subscriber($email, $ip,
                $options['aweber_register_subscriber_listid'], $username,
                $options['aweber_register_subscriber_tags']);
        }
    }

    /**
        * Add content to the header tag.
        *
        * Hook for adding additional tags to the document's HEAD tag.
        * @return void
        */
    function addHeaderCode() {
        if (function_exists('wp_enqueue_script')) {
            // Admin page scripts
            if (is_admin()) {
                wp_enqueue_script('jquery');
            }
        }
    }

    /**
        * Get admin panel options.
        *
        * Retrieve admin panel settings variables as stored within wordpress.
        * @return array
        */
    function getAdminOptions() {
        $pluginAdminOptions = array(
            'consumer_key'    => null,
            'consumer_secret' => null,
            'access_key'      => null,
            'access_secret'   => null,
        );
        $options = get_option($this->adminOptionsName);
        if (!empty($options)) {
            foreach ($options as $key => $option) {
                $pluginAdminOptions[$key] = $option;
            }
        }
        update_option($this->adminOptionsName, $pluginAdminOptions);
        return $pluginAdminOptions;
    }

    /**
        * Print admin panel settings page.
        *
        * Echo the HTML for the admin panel settings page.
        * @return void
        */
    function printAdminPage() {
        $options = get_option($this->adminOptionsName);
        include(dirname(__FILE__) . '/aweber_forms_import_admin.php');
    }

    function printSignupInfo () {
        $options = get_option($this->adminOptionsName);
        require_once(dirname(__FILE__) . '/aweber_track_signup_form.php');
    }

    public function showLandingPage() {
        require_once(dirname(__FILE__) . '/aweber_landing_page.php');
    }

    public function printSubscribers() {
        require_once(dirname(__FILE__) . '/aweber_subscribers.php');
    }

    function printSystemInfo () {
        $options = get_option($this->adminOptionsName);
        require_once(dirname(__FILE__) . '/aweber_system_info.php');
    }

    function showConnectionPage() {
        require_once(dirname(__FILE__) . '/aweber_connection.php');
    }

    function attachAWeberheader() {
        require_once(dirname(__FILE__) . '/aweber_header_section.php');
    }

    function add_alert_message_html($message_type = '', $message = '', $extra_classes = '') {
        $css_class_names = $svg = '';
        if ($message_type == 'positive') {
            $css_class_names .= ' aweber-alert-positive';
            $svg = '<svg xmlns="https://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24px" height="24px" xmlns:xlink="https://www.w3.org/1999/xlink" role="img" data-src="assets/toolkit/images/svg/check-circle.svg" class="injected-svg icon"><path d="M12 0C5.4 0 0 5.4 0 12s5.4 12 12 12 12-5.4 12-12S18.6 0 12 0zm6.8 8.9L11 16.7c-.2.2-.6.4-.9.4s-.7-.1-1-.4L5 12.6c-.5-.5-.5-1.3 0-1.8s1.3-.5 1.8 0L10 14l7-6.9c.5-.5 1.3-.5 1.8 0s.5 1.3 0 1.8z" role="presentation"></path></svg>';
        } else if($message_type == 'negative') {
            $css_class_names .= ' aweber-alert-negative';
            $svg = '<svg xmlns="https://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24px" height="24px" xmlns:xlink="https://www.w3.org/1999/xlink" role="img" data-src="assets/toolkit/images/svg/alert.svg" class="injected-svg icon"><path d="M22.3 11.3l-9.6-9.6c-.4-.4-1-.4-1.4 0l-9.6 9.6c-.4.4-.4 1 0 1.4l9.6 9.6c.4.4 1 .4 1.4 0l9.6-9.6c.4-.4.4-1 0-1.4zM10.8 6.9c0-.7.6-1.2 1.2-1.2s1.2.6 1.2 1.2v6.4c0 .7-.6 1.2-1.2 1.2s-1.2-.6-1.2-1.2V6.9zM12 18.5c-.7 0-1.3-.6-1.3-1.3s.6-1.3 1.3-1.3 1.3.6 1.3 1.3-.6 1.3-1.3 1.3z" role="presentation"></path></svg>';
        }
        $css_class_names .= ' ' . $extra_classes;
        echo wp_kses(
            '<div class="aweber-alert ' . $css_class_names . '">' . $svg . '<p>'.  $message . '</p></div>', $this->getAllowedTags());
    }

    /**
        * Auto load the AWeber Analytics script.
        *
        * Adds the analytics plugin in head tag
        * @return void
        */
    function loadAWeberPluginScripts() {
        $options = get_option($this->widgetOptionsName);

        // Add the script if: 1. Auto add Analytics javascript is enabled 2. AWeber Analytics src not null
        // (aweber_add_analytics_checkbox/aweber_analytics_src are kept in sync automatically on connect
        // by ensureAnalyticsAutoEnabled() - no longer gated on aweber_webform_oauth_removed, which was
        // only ever set by saving the Extras form and left the script inactive on a fresh connect where
        // the user never opens/saves Extras, e.g. right after clicking Connect on the redesigned Settings page).
        if (isset($options['aweber_add_analytics_checkbox'])
            && $options['aweber_add_analytics_checkbox'] == "ON"
            && !empty($options['aweber_analytics_src'])) {

            $src = $options['aweber_analytics_src'];

            // universal-script (CC-11077) reads an analytics=off query param directly
            // off its own script src to suppress analytics client-side - no API call or
            // auth needed. Off-only by design: omit the param entirely when tracking is
            // enabled, so account-level defaults apply exactly as before.
            if ($this->getAnalyticsTrackingPreference() !== 'ON') {
                $src = add_query_arg('analytics', 'off', $src);
            }

            // Parameters: $handle, $src, $deps, $ver, $in_footer
            wp_enqueue_script( 'script', $src, [], AWEBER_PLUGIN_VERSION, false);
        }
    }

    /**
        * Get widget options.
        *
        * Retrieve widget control settings variables as stored within wordpress.
        * @return array
        */
    function getWidgetOptions() {
        $pluginWidgetOptions = array(
            'list'         => null,
            'webform'      => null,
            'form_snippet' => null,
            'list_id_create_subscriber' => null,
            'create_subscriber_comment_checkbox' => 'ON',
            'create_subscriber_registration_checkbox' => 'ON',
            'aweber_comment_subscriber_text' => "Sign up to our newsletter!",
            'aweber_register_subscriber_text' => "Sign up to our newsletter!",
            'aweber_register_subscriber_listid' => null,
            'aweber_comment_subscriber_listid'  => null,
            'aweber_add_analytics_checkbox' => 'OFF',
            'aweber_analytics_src'  => null,
            'create_sub_comment_ids' => array(),
        );
        $options = get_option($this->widgetOptionsName);
        if (!empty($options)) {
            foreach ($options as $key => $option) {
                $pluginWidgetOptions[$key] = $option;
            }
        }
        update_option($this->widgetOptionsName, $pluginWidgetOptions);
        return $pluginWidgetOptions;
    }

    /**
        * Fetch AWeber Shortcodes
        *
        * Retrives the AWeber shortcodes from the result passed and pushes into the Shortcode array.
        * @return Void
        */
    private function fetchShortCodesFromPOSTContent($results, &$shortcodes) {
        foreach($results as $result) {
            preg_match_all( '/\[aweber(.*?)\]/', $result->post_content, $matches);
            foreach ($matches[1] as $list) {
                $attributes = shortcode_parse_atts($list);

                if (!empty($attributes['formid'])) {
                    $location = array('type' => ucfirst($result->post_type), 'title' => $result->post_title, 'link' => get_permalink($result->ID));

                    if (!array_key_exists($attributes['formid'], $shortcodes)) {
                        $shortcodes[$attributes['formid']] = array('shortcode' => $list, 'areas' => array());
                    }
                    array_push($shortcodes[$attributes['formid']]['areas'], $location);
                }
            }
        }
    }

    /**
        * Fetch AWeber Shortcodes
        *
        * Retrives the AWeber shortcodes from the result passed and pushes into the Shortcode array.
        * @return Void
        */
    private function fetchShortCodesFromWidgetContent($results, &$shortcodes) {
        foreach($results as $result) {
            $widget_options = get_option($result->option_name);
            foreach ($widget_options as $key => $option) {
                $matches = preg_grep('/\[aweber(.*?)\]/', is_array($option) ? $option : array());
                foreach ($matches as $k => $list) {
                    $attributes = shortcode_parse_atts($list);
                    if (!empty($attributes['formid'])) {
                        $widget_name  = explode('_', $result->option_name)[1] . '-' . $key;
                        $location = array('type' => 'Shortcode Widget', 'title' => $this->getWidgetSidebarName($widget_name), 'link' => FALSE);

                        if (!array_key_exists($attributes['formid'], $shortcodes)) {
                            $shortcodes[$attributes['formid']] = array('shortcode' => $list, 'areas' => array());
                        }

                        if (array_search($location['title'], array_column($shortcodes[$attributes['formid']]['areas'], 'title')) === false) {
                            array_push($shortcodes[$attributes['formid']]['areas'], $location);
                        }
                    }
                }
            }
        }
    }

    /**
        * Fetch Shortcodes from sites
        *
        * Retrives the AWeber shortcodes from the wp_posts and wp_options table.
        * @return array
        */
    public function getShortCodeFromSite() {
        $shortcodes = array();

        global $wpdb;
        $args = array(
            'post_status'   => 'publish',
            'post_type'     => array('page', 'post'),
            'numberposts'   => 100,
            's'             => '[aweber ',
            'offset'        => 0
        );

        do {
            $result = get_posts($args);
            $this->fetchShortCodesFromPOSTContent($result, $shortcodes);
            $args['offset'] += count($result);
        } while (count($result) >= $args['numberposts']);

        $this->fetchShortCodesFromWidgetContent(
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->prefix}options WHERE option_value LIKE %s AND option_name LIKE %s",
                    ['%[aweber %', 'widget_%']
                )
            ),
            $shortcodes
        );
        return $shortcodes;
    }

    public function createWordpressPage() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('edit_pages') || !wp_verify_nonce($nonce, 'aweber_create_page')) {
            wp_send_json_error('Unauthorized', 403);
        }

        // Create post object
        $my_post = array(
            'post_title'    => wp_strip_all_tags( $_POST['page_name'] ),
            'post_status'   => 'publish',
            'post_name'     => sanitize_title_with_dashes($_POST['page_path']),
            'post_type'     => 'page',
            'page_template' => 'aweber_landing_page',
        );
        // Insert the post into the database
        $post_id = wp_insert_post( $my_post );
        if (is_wp_error($post_id)) {
            $response = array(
                'status'  => 'error',
                'message' => $post_id->get_error_message()
            );
        } else {
            $response = $this->loadLandingPageContent($post_id, False);
        }
        echo json_encode($response);
        $this->_end_response();
    }

    private function isLinkedToPost($post_id) {
        $links = get_option('aweber_landing_page_links');
        if (empty($links))
            return False;
        if (array_search($post_id, array_column($links, 'post_id')) !== False) {
            return True;
        }
        return False;
    }

    public function getWordpressPages() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('edit_pages') || !wp_verify_nonce($nonce, 'get_wordpress_pages')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $pages = array();
        foreach(get_pages(array('sort_order' => 'DESC', 'sort_column'  => 'post_date')) as $page) {
            if (!empty($page->post_title) && !empty($page->post_name)) {
                array_push($pages, array(
                    'post_id'=> $page->ID,
                    'name'  => $page->post_title,
                    'path'  => '/' . $page->post_name,
                    'linked'=> $this->isLinkedToPost($page->ID)
                ));
            }
        }
        echo json_encode(array('pages' => $pages));
        $this->_end_response(); 
    }

    private function link_post_page($landing_page_id, $post_id, $published_at = '') {
        $links = get_option('aweber_landing_page_links');
        if (empty($links))
            $links = array(); 
        $links[$landing_page_id] = array(
            'post_id'   => $post_id,
            'synced_on' => gmdate('Y-m-d H:i:s'),
            // published_at of the imported content; a publish during the import must still show as stale.
            'published_at' => (string) $published_at,
        );
        update_option('aweber_landing_page_links', $links);
    }

    private function get_linked_post($landing_page_id) {
        $links = get_option('aweber_landing_page_links');
        if (isset($links[$landing_page_id])) {
            $page = get_post($links[$landing_page_id]['post_id']);
            if ($page) {
                return array(
                    'post_id'  => $page->ID,
                    // Raw GMT string, not pre-formatted - callers compare this against the
                    // landing page's published_at to compute sync status.
                    'synced_on' => $links[$landing_page_id]['synced_on'],
                    'synced_published_at' => isset($links[$landing_page_id]['published_at']) ? $links[$landing_page_id]['published_at'] : '',
                    'page_path' => '/' . $page->post_name,
                    'page_title' => $page->post_title,
                    'page_link' => get_permalink($page->ID)
                );
            }
        }
        return False;
    }

    /**
        * Sync status for a linked landing page.
        *
        * Compares the AWeber page's publish timestamp against when we last
        * synced its content into WordPress, so the UI can show one clear
        * status instead of two raw dates for the user to compare themselves.
        *
        * @param string $published_at ISO8601 timestamp from the AWeber API, possibly empty.
        * @param string $synced_on GMT 'Y-m-d H:i:s' timestamp from link_post_page().
        * @param string $synced_published_at published_at of the imported content; empty for links saved before 7.4.0.
        * @return array{status: string, synced_ago: string, tooltip: string}
        */
    private function getSyncStatus($published_at, $synced_on, $synced_published_at = '') {
        $date_format = 'D, M j, Y, g:i A T';
        $synced_timestamp = strtotime($synced_on);
        $published_timestamp = !empty($published_at) ? strtotime($published_at) : 0;

        $tooltip = 'Published: ' . ($published_timestamp ? gmdate($date_format, $published_timestamp) : 'Unknown')
            . "\n" . 'Last synced: ' . gmdate($date_format, $synced_timestamp);

        $imported_timestamp = !empty($synced_published_at) ? strtotime($synced_published_at) : $synced_timestamp;
        if ($published_timestamp > $imported_timestamp) {
            return array(
                'status' => 'stale',
                'synced_ago' => human_time_diff($synced_timestamp) . ' ago',
                'tooltip' => $tooltip,
            );
        }
        return array('status' => 'up_to_date', 'synced_ago' => '', 'tooltip' => $tooltip);
    }

    /**
        * Count of linked landing pages that need a resync, across every list in
        * the account - not just whichever list happens to be selected in the
        * dropdown - so the admin menu badge reflects the whole account. Also
        * records which specific lists those stale pages live in, so the Landing
        * Pages screen can jump straight to one instead of the badge pointing
        * at a count with no way to find it.
        */
    private function getStaleLandingPageData() {
        $data = array('count' => 0, 'stale_lists' => array());

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        if (!$this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
            return $data;
        }

        // Call the API directly: getAWeberAccount() deauthorizes on token errors,
        // and a background badge scan must never disconnect the plugin.
        try {
            $aweber = $this->getAWeberAPI();
            if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                $account = $aweber->getAccount();
            } else {
                $account = $aweber->getAccount(
                    $pluginAdminOptions['access_key'], $pluginAdminOptions['access_secret']);
            }
            if (!is_object($account)) {
                return null;
            }
            $lists = $account->lists;
        } catch (\Exception $exc) {
            error_log('AWeber stale landing page scan failed: ' . $exc->getMessage());
            return null;
        }

        foreach ($lists as $list) {
            $page_url = '/accounts/' . $account->id . '/lists/' . $list->id . '/landing_pages';
            try {
                $landing_pages = $account->loadFromUrl($page_url);
            } catch (AWeberException $exc) {
                // A partial count must not replace the last good one.
                error_log('AWeber stale landing page scan failed: ' . $exc->getMessage() . ' path=' . $page_url);
                return null;
            }
            $list_stale_count = 0;
            foreach ($landing_pages->data['entries'] as $page) {
                if (!isset($page['status'], $page['id']) || $page['status'] != 'published') {
                    continue;
                }
                $post = $this->get_linked_post($page['id']);
                if (!$post) {
                    continue;
                }
                $published_at = isset($page['published_at']) ? $page['published_at'] : '';
                $sync = $this->getSyncStatus($published_at, $post['synced_on'], $post['synced_published_at']);
                if ($sync['status'] == 'stale') {
                    $list_stale_count++;
                }
            }
            if ($list_stale_count > 0) {
                $data['count'] += $list_stale_count;
                $data['stale_lists'][] = array(
                    'id'    => (string) $list->id,
                    'name'  => $list->name,
                    'count' => $list_stale_count,
                );
            }
        }
        return $data;
    }

    /**
        * Stale landing page data for the admin menu badge. Never calls the API:
        * it reads the cached scan, or the last good scan once the cache expires.
        */
    public function getStaleLandingPageDataCached() {
        $cached = get_transient('aweber_stale_landing_pages_data');
        if (is_array($cached)) {
            return $cached;
        }
        $last = get_option('aweber_stale_landing_pages_last');
        return is_array($last) ? $last : array('count' => 0, 'stale_lists' => array());
    }

    /**
        * Rescan the account for stale landing pages when the cache has expired.
        * Only the Landing Pages screen calls this, so unrelated admin requests
        * never wait on the AWeber API. A failed scan keeps the last good count
        * and retries after a short backoff.
        */
    public function refreshStaleLandingPageData() {
        if (!current_user_can('manage_options') || get_transient('aweber_stale_landing_pages_data') !== false) {
            return;
        }
        $data = $this->getStaleLandingPageData();
        if ($data === null) {
            set_transient('aweber_stale_landing_pages_data', $this->getStaleLandingPageDataCached(), 5 * MINUTE_IN_SECONDS);
            return;
        }
        set_transient('aweber_stale_landing_pages_data', $data, HOUR_IN_SECONDS);
        update_option('aweber_stale_landing_pages_last', $data, false);
    }

    private function clearStaleLandingPageData() {
        delete_transient('aweber_stale_landing_pages_data');
        delete_option('aweber_stale_landing_pages_last');
    }

    private function updatePageData($landing_page_id, $post_data, $published_at = '') {
        $post = wp_update_post($post_data);
        if (is_wp_error($post)) {
            $response = array(
                'status'  => 'error',
                'message' => $post->get_error_message()
            );
        } else {
            $this->link_post_page($landing_page_id, $post_data['ID'], $published_at);
            $this->clearStaleLandingPageData();
            $response = array(
                'status' => 'success',
                'page' => $this->get_linked_post($landing_page_id)
            );
        }
        return $response;
    }

    public function getAWeberLandingpages() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('edit_pages') || !wp_verify_nonce($nonce, 'get_landing_pages')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $list_id = $_GET['list_id'];

        if (empty($list_id)) {
            echo json_encode(array('status' => 'error', 'message' => 'list id not found in the request.'));
            $this->_end_response();
        }

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        $options = get_option($this->widgetOptionsName);
        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (isset($response['account'])) {
            // Get the AWeber account reference
            $account = $response['account'];

            $page_url = '/accounts/' . $account->id . '/lists/' . $list_id . '/landing_pages';
            try {
                $landing_pages = $account->loadFromUrl($page_url);
            } catch (AWeberException $exc) {
                echo json_encode($this->buildApiErrorResponse($exc, $page_url, true));
                $this->_end_response();
            }
            if (!isset($landing_pages->data['entries']) || !is_array($landing_pages->data['entries'])) {
                error_log('AWeber API error: response has no entries path=' . $page_url);
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'An unexpected error occurred. The AWeber API returned an invalid landing pages response. Please try again.'
                ));
                $this->_end_response();
            }
            $entries = $landing_pages->data['entries'];

            $pages = array();
            foreach ($entries as $page) {
                if (!isset($page['id'])) {
                    continue;
                }
                $status = isset($page['status']) ? $page['status'] : '';
                $post = $this->get_linked_post($page['id']);

                // Pages that were never linked and aren't currently published have
                // nothing for the admin to do here - skip them. But a page that's
                // already linked to a WordPress page needs to stay visible even
                // after being unpublished, so the admin can see why it can no
                // longer be resynced instead of the row just disappearing.
                if ($status != 'published' && !$post) {
                    continue;
                }

                $row = array(
                    'id'    => $page['id'],
                    'name'  => isset($page['name']) && trim((string) $page['name']) !== '' ? $page['name'] : 'Untitled Landing Page',
                    'preview'   => isset($page['published_url']) ? $page['published_url'] : '',
                    'sync_status' => 'unlinked',
                    'synced_ago' => '',
                    'sync_tooltip' => '',
                    'post_id'   => 0,
                    'page_title'=> '-',
                    'page_path' => '-',
                    'page_link' => '#'
                );
                if ($post) {
                    $row['post_id'] = $post['post_id'];
                    $row['page_title'] = $post['page_title'];
                    $row['page_path'] = $post['page_path'];
                    $row['page_link'] = get_permalink($post['post_id']);
                    if ($status != 'published') {
                        $row['sync_status'] = 'unpublished';
                        $row['sync_tooltip'] = 'This landing page was unpublished in AWeber, so it can no longer be resynced.';
                    } else {
                        $published_at = isset($page['published_at']) ? $page['published_at'] : '';
                        $sync = $this->getSyncStatus($published_at, $post['synced_on'], $post['synced_published_at']);
                        $row['sync_status'] = $sync['status'];
                        $row['synced_ago'] = $sync['synced_ago'];
                        $row['sync_tooltip'] = $sync['tooltip'];
                    }
                }
                array_push($pages, $row);
            }
            if (empty($pages)){
                $response = array(
                    'status' => 'error',
                    'message' => 'You do not have any landing pages for the selected list.'
                );
            } else {
                $response = array('status' => 'success', 'data' => $pages);
            }

            $options['selected_landing_page_list_id'] = $list_id;
            update_option($this->widgetOptionsName, $options);
        }

        echo json_encode($response);
        $this->_end_response();
    }

    private function createCurrentPostCopy($post_id) {
        # Get the current post information.
        $post = (array) get_post($post_id);

        # returns an empty string when the value of the page_template is either empty or 'default'.
        $page_template = get_page_template_slug($post_id);
        if (!empty($page_template)) {
            $post['page_template'] = $page_template;
        }
        # Unset few columns.
        unset($post['ID']);
        unset($post['post_date_gmt']);
        unset($post['post_modified']);
        unset($post['post_modified_gmt']);
        unset($post['post_modified_gmt']);
        # So that, it will visible only to admin users.
        $post['post_status'] = 'private';
        $post['post_title'] = $post['post_title'] . ' (' . gmdate("c") . ')';

        // Insert the post into the database
        wp_insert_post($post);
    }

    public function loadLandingPageContent($post_id = NULL, $create_post_copy=True) {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        // createWordpressPage uses the aweber_create_page nonce and calls this current function.
        $valid_nonce = wp_verify_nonce($nonce, 'aweber_create_page') || wp_verify_nonce($nonce, 'aweber_link_page');
        if (!current_user_can('edit_pages') || !$valid_nonce) {
            wp_send_json_error('Unauthorized', 403);
        }

        if (empty($post_id)) {
            $post_id = sanitize_post_field('ID', $_POST['post_id'], $_POST['post_id'], 'db');
        }
        $landing_page_id = $_POST['landing_page_id'];

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $options = get_option($this->widgetOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (isset($response['account'])) {
            // Get the AWeber account reference
            $account = $response['account'];

            $list_id = $options['selected_landing_page_list_id'];
            $landing_page_url = '/accounts/' . $account->id . '/lists/' . $list_id . '/landing_pages/'.$landing_page_id;
            try {
                $landing_page_content = $account->loadFromUrl($landing_page_url);
            } catch (AWeberException $exc) {
                if (!$create_post_copy) {
                    wp_delete_post($post_id, true);
                }
                echo json_encode($this->buildApiErrorResponse($exc, $landing_page_url, true));
                $this->_end_response();
            }

            if (empty($landing_page_content->data['published_html'])) {
                // createWordpressPage inserted this post just now; do not leave it published and blank.
                if (!$create_post_copy) {
                    wp_delete_post($post_id, true);
                }
                echo json_encode(array('status' => 'error', 'message' => 'The landing page has no published content.'));
                $this->_end_response();
            }
            $content = $landing_page_content->data['published_html'];
            $content = preg_replace("/[\r\n\t]+/", "", $content);

            if ($create_post_copy) {
                # Create a copy of the current page, only if it is exisitng post.
                $this->createCurrentPostCopy($post_id);
            }
            # Update the Landing page content into the current post.
            $post_data = array(
                'ID'    => $post_id,
                'post_content'  => $content,
                'page_template' => 'aweber_landing_page'
            );
            $published_at = isset($landing_page_content->data['published_at']) ? $landing_page_content->data['published_at'] : '';
            $response = $this->updatePageData($landing_page_id, $post_data, $published_at);
        } elseif (!$create_post_copy) {
            wp_delete_post($post_id, true);
        }
        echo json_encode($response);
        $this->_end_response();
    }

    public function getPreviousPostContent($post_id) {
        $current_post = get_post($post_id);
        # Parse the URL and get the query param.
        $query_param = wp_parse_url($current_post->guid, PHP_URL_QUERY);
        global $wpdb;

        # By using the guid value from current_post, get the previous post_id.
        $previous_post = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}posts WHERE
                ID != %d AND post_status NOT IN ('trash', 'inherit') AND guid LIKE %s
                ORDER BY ID DESC LIMIT 1",
                [$post_id, '%?' . $query_param]
            )
        );
        if (empty($previous_post)) {
            return False;
        }
        # Get the first record and convert to array.
        $previous_post = (array) $previous_post[0];
        # returns an empty string when the value of the page_template is either empty or 'default'.
        $page_template = get_page_template_slug($previous_post['ID']);
        if (empty($page_template)) {
            $previous_post['page_template'] = 'default';
        } else{
            $previous_post['page_template'] = $page_template;
        }

        # Now delete the previous Post. True => Force delete
        # wp_delete_post($previous_post['ID'], true);

        # Return the content of the Previous post.
        return $previous_post;
    }

    private function validISO8601Date($matched) {
        # strtotime returns timestamp if valid date or else False.
        if (strtotime(trim($matched[0], '()'))) {
            return '';
        }
        return $matched[0];
    }

    public function unLinklandingPage() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('edit_pages') || !wp_verify_nonce($nonce, 'aweber_unlink_page')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $post_id = sanitize_post_field('ID', $_POST['post_id'], $_POST['post_id'], 'db');
        $landing_page_id = $_POST['landing_page_id'];

        $response = array('status' => 'error', 'message' => 'This landing page is not linked to a WordPress page.');
        $links = get_option('aweber_landing_page_links');
        if (isset($links[$landing_page_id])) {
            # Get post content before linking to AWeber Landing Pages.
            $previous_post = $this->getPreviousPostContent($post_id);
            if (empty($previous_post)) {
                $post_data = array(
                    'post_content'  => '<div><h3 class="aweber-page-not-reverted">
                    The customer page could not be reverted</h3></div>',
                );
            } else {
                $title = preg_replace_callback("/\([^)]+\)/",
                            array($this, "validISO8601Date"), $previous_post['post_title']);
                $post_data = array(
        'post_author'   => $previous_post['post_author'],
                    'post_content'  => $previous_post['post_content'],
                    'page_template' => $previous_post['page_template'],
                    'post_title'    => $title,
                    'post_excerpt'  => $previous_post['post_excerpt'],
                    'comment_status'=> $previous_post['comment_status'],
                    'ping_status'   => $previous_post['ping_status'],
                    'post_password' => $previous_post['post_password'],
                    'to_ping'       => $previous_post['to_ping'],
                    'pinged'        => $previous_post['pinged'],
                    'post_content_filtered' => $previous_post['post_content_filtered'],
                    'post_parent'   => $previous_post['post_parent'],
                    'menu_order'    => $previous_post['menu_order'],
                    'post_mime_type'=> $previous_post['post_mime_type'],
                    'comment_count' => $previous_post['comment_count']
                );
            }
            $post_data['ID'] = $post_id;
            $response = $this->updatePageData($landing_page_id, $post_data);
            if ($response['status'] == 'success') {
                unset($links[$landing_page_id]);
                update_option('aweber_landing_page_links', $links);
            }
        }
        echo json_encode($response);
        $this->_end_response();
    }

    function getSignupWebformsList() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('manage_options') || !wp_verify_nonce($nonce, 'get_signup_webforms')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $listId = $_GET['list_id'];
        $type    = $_GET['type'];

        if (empty($listId)) {
            echo json_encode(array('status' => 'error', 'message' => 'list id not found in the request.'));
            $this->_end_response();
        }

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $options = get_option($this->widgetOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

        // Fetch Aweber account, using OAuth1 or OAuth2.
        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (!isset($response['account'])) {
            echo json_encode($response);
            $this->_end_response();
        }
        // Get the AWeber account reference
        $account = $response['account'];

        $shortcodes = $this->getShortCodeFromSite();
        $getWidgetSidebarName = $this->getWidgetSidebarName($this->widgetOptionsName);

        $listWebForms = array();
        $activeWebformId = NULL;
        if (!empty($options['webform'])) {
            $activeWebformId = explode('/', $options['webform'])[6];
        }
        if ($type == 'sigup-form') {
            foreach ($account->getWebFormsForList($listId) as $webform) {
                $tagLists = $webform->tags;
                if(!empty($tagLists)){
                    $tagLists = implode(", ", iterator_to_array($tagLists));
                }
                $conPerc = number_format((float)$webform->conversion_percentage, 2, '.', '');

                $currentWebformId = explode('/', $webform->url)[6];
                $widgetLocations = array();
                if ($activeWebformId == $currentWebformId && $getWidgetSidebarName != '-') {
                    array_push($widgetLocations, array(
                        'type'  => 'Widget',
                        'title' => $getWidgetSidebarName,
                        'link'  => FALSE
                    ));
                }
                if (array_key_exists($currentWebformId, $shortcodes)) {
                    if (!empty($widgetLocations)) {
                        array_push($shortcodes[$currentWebformId]['areas'], $widgetLocations[0]);
                    }
                    $widgetLocations = $shortcodes[$currentWebformId]['areas'];
                }

                array_push($listWebForms, array(
                    'id'    => $currentWebformId,
                    'name'  => $this->_displayFormName($webform->name, $currentWebformId),
                    'tags'  => $tagLists,
                    'type'  => $webform->type,
                    'preview_form'  => $webform->html_source_link,
                    'displays'      => $webform->total_displays,
                    'submissions'   => $webform->total_submissions,
                    'conversion_rate' => $conPerc.'%',
                    'is_active' => $this->_isWebformActive($webform),
                    'shortcode' => '[aweber listid="'.$listId.'" formid="'.$currentWebformId.'" formtype="webform"]',
                    'location'  => json_encode($widgetLocations)
                ));
            }
            $options['selected_signup_form_list_id'] = $listId;
            update_option($this->widgetOptionsName, $options);
        }

        if (empty($listWebForms)):
            $response = array(
                'status' => 'error',
                'message' => 'You do not have any Sign Up Forms for the selected list.'
            );
        else:
            $response = array('status' => 'success', 'data' => $listWebForms);
        endif;

        echo json_encode($response);
        $this->_end_response();
    }

    public function getAWeberWebformShortCodes(){
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        $is_capable = current_user_can('edit_posts') || current_user_can('edit_pages');
        if (!$is_capable || !wp_verify_nonce($nonce, 'get_aweber_webform_shortcodes')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $options = get_option($this->widgetOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

        // Fetch Aweber account, using OAuth1 or OAuth2.
        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (!isset($response['account'])) {
            echo json_encode($response);
            $this->_end_response();
        }
        // Get AWeber account reference
        $account = $response['account'];

        $lists = array();
        foreach ($account->lists as $list) {
            $lists[$list->id] = $list->name;
        }

        // Unpublished forms have no form script. Do not offer them as choices,
        // but return them so that the pickers can label a saved selection.
        $list_of_shortcodes = array();
        $inactive_shortcodes = array();
        foreach ($account->getWebForms() as $webform) {
            $list_id = explode('/', $webform->url)[4];
            if (array_key_exists($list_id, $lists)) {
                $form_id = explode('/', $webform->url)[6];
                $shortcode = array(
                    'text'      => $this->_displayFormName($webform->name, $form_id),
                    'list_id'   => $list_id,
                    'list_name' => $lists[$list_id],
                    'value' => $list_id . '-' . $form_id . '-webform'
                );
                if ($this->_isWebformActive($webform)) {
                    $list_of_shortcodes[] = $shortcode;
                } else {
                    $inactive_shortcodes[] = $shortcode;
                }
            }
        }

        $sortByList = function($a, $b){
            return $b['list_id'] - $a['list_id'];
        };
        usort($list_of_shortcodes, $sortByList);
        usort($inactive_shortcodes, $sortByList);

        if (!empty($list_of_shortcodes)):
            $response = array(
                'status' => 'success',
                'short_codes' => $list_of_shortcodes,
                'inactive_short_codes' => $inactive_shortcodes
            );
        elseif (!empty($inactive_shortcodes)):
            $response = array(
                'status' => 'error',
                'message' => 'You have no active sign up forms. Publish a form in AWeber, then try again.',
                'inactive_short_codes' => $inactive_shortcodes
            );
        else:
            $response = array('status' => 'error', 'message' => 'No short codes found for the selected list.');
        endif;

        echo json_encode($response);
        $this->_end_response();
    }

    private function getWidgetSidebarName($widget_name) {
        $widget_sidebar_name = '-';
        foreach (wp_get_sidebars_widgets() as $key => $value) {
            if (!empty($value) && in_array(strtolower($widget_name), $value)) {
                global $wp_registered_sidebars;

                foreach ($wp_registered_sidebars as $sidebars) {
                    if (!empty($sidebars['id']) && $sidebars['id'] == $key) {
                        $widget_sidebar_name = $sidebars['name'];
                        break;
                    }
                }
            }
        }
        return $widget_sidebar_name;
    }

    /**
        * Print error message in the browser.
        *
        * Echo the HTML with the respective error code and error message.
        * @return void
        */
    function displayCustomErrorMessages($response_error_code = '', $response_error_message = '', $return_message = 0) {
        $kb_link = "https://docs.aweber.com/integrations/integrations/how-do-i-install-the-aweber-for-wordpress-plugin";
        $message = '';
        switch ($response_error_code) {
            case '400':
                // Suppressed the error from the users.
                if ($response_error_message == 'invalid_request') {
                    // True, means it OAuth2 400 error occured.
                    // When the user disconnect the Wordpress integration in his account.
                    $message = 'OAuth2 Authorization not granted. Please <a href="' . $this->getReauthUrl() . '">click here</a> to reauthorize.';
                    // Update the error in the table.
                    update_option('aweber_oauth_error', $message);
                }
                break;

            case '401':
                // Trim the whitespaces at the end.
                $response_error_message = trim($response_error_message);
                // Trim the dot at the end. So that the dot will not be duplicated in the message.
                $response_error_message = trim($response_error_message, '.');

                $message = 'Authorization not granted. (401) ' . $response_error_message . '. Please <a href="' . $this->getReauthUrl() . '">click here</a> to reauthorize.';
                // Update the error in the tale.
                update_option('aweber_oauth_error', $message);
                if (stripos($message, 'expired timestamp') !== false) {
                    $message = 'An unexpected error occurred. 
                        The clock time on your server doesn\'t appear to be the current time.';
                }
                break;
            
            case '403':
                $message = 'An unexpected error occurred: (403) ' . $response_error_message;
                if (stripos($response_error_message, 'suspended') !== false || stripos($response_error_message, 'hold') !== false) {
                    $message = 'Your AWeber account is not active or temporarily suspended.';
                } else if (stripos($response_error_message, 'at this time') !== false) {
                    // Suppressed the error from the users.
                    $message = '';
                }
                break;

            default:
                $message = "An unexpected error occurred. (".$response_error_code.") " . $response_error_message;
                if (empty($response_error_code) && stripos($response_error_message, 'Authorization code entered') !== false) {
                    $message = $response_error_message;
                } else if (empty($response_error_code) || stripos($response_error_message, 'Connection time') !== false || stripos($response_error_message, 'http_request_failed') !== false) {
                    $message = 'An unexpected error occurred. Please check your internet connection and try again.';
                }
                break;
        }
        if ($return_message) {
            return $message;
        }

        $message = $message . '<br><br> Please refer to the <a target="_blank" href="' . $kb_link . '">knowledge base</a>
                 for assistance or email us at <a href="mailto:help@aweber.com">help@aweber.com</a>';
        $this->add_alert_message_html('negative', $message, 'aweber-body-wrapper');
    }

    /**
        * Print widget in sidepanel.
        *
        * Echo the HTML for the widget handle.
        * @return void
        */
    function printWidget($args) {
        extract($args, EXTR_SKIP);

        if (isset($before_widget) && !empty($before_widget)) {
            echo wp_kses_post($before_widget);
        }

        if (isset($before_title) && !empty($before_title)) {
            echo wp_kses_post($before_title);
        }
        if (isset($title) && !empty($title)) {
            echo wp_kses_post($title);
        }
        if (isset($after_title) && !empty($after_title)) {
            echo wp_kses_post($after_title);
        }

        echo wp_kses(
            '<!-- AWeber for WordPress ' . AWEBER_PLUGIN_VERSION . ' -->' . $this->getWebformSnippet(),
            $this->getAllowedTags()
        );

        if (isset($after_widget) && !empty($after_widget)) {
            echo wp_kses_post($after_widget);
        }
    }

    /**
        * Get a new AWeber API object
        *
        * Wrapper for AWeber API generation
        * @return AWeberAPI
        */
    function _get_aweber_api($consumer_key, $consumer_secret) {
        return new AWeberAPI($consumer_key, $consumer_secret);
    }

    /**
     * Gets the AWeber OAuth2 API instance.
     *
     * Retrieves stored OAuth2 tokens and validates their integrity before
     * constructing the API object. Returns an uninitialized API object if
     * tokens are missing or invalid.
     *
     * @return AWeberOAuth2API The OAuth2 API instance.
     */
    public function getAWeberOAuth2API() {
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        if ($this->validateOAuth2TokenIntegrity($oauth2TokensOptions)) {
            return new AWeberOAuth2API(
                $oauth2TokensOptions['access_token'],
                $oauth2TokensOptions['refresh_token'],
                $oauth2TokensOptions['expires_on']
            );
        }
        return new AWeberOAuth2API();
    }

    /**
     * Checks whether an AWeber token exists for the plugin.
     *
     * Determines if either OAuth1 or OAuth2 credentials are present and valid.
     * Checks OAuth1 credentials first, then falls back to OAuth2 validation.
     *
     * @param array $pluginAdminOptions The plugin admin options containing OAuth1 credentials.
     * @param array $oauth2TokensOptions The OAuth2 tokens options.
     * @return boolean True if valid tokens exist, false otherwise.
     */
    public function doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions) {
        if (!empty($pluginAdminOptions['access_key'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('[AWeber Plugin] Uses OAuth1 connection.');
            }
            return True;
        }
        // Validate for the OAuth2 tokens.
        return $this->validateOAuth2TokenIntegrity($oauth2TokensOptions);
    }

    /**
     * Validates OAuth2 token integrity and logs diagnostic information
     * when tokens are missing or potentially corrupted.
     *
     * This helps diagnose OAuth connection persistence issues that may
     * be caused by database optimization plugins, plugin conflicts,
     * or other environmental factors.
     * @param array $oauth2TokensOptions OAuth2 tokens.
     * @return boolean Whether OAuth2 tokens are 'valid' or not.
     */
    public function validateOAuth2TokenIntegrity($oauth2TokensOptions = null) {
        $issues = array();

        // Check if tokens exist
        if (empty($oauth2TokensOptions)) {
            $issues[] = 'OAuth2 tokens option is empty or missing from database';
        } elseif (!is_array($oauth2TokensOptions)) {
            $issues[] = 'OAuth2 tokens option is not an array (may be corrupted)';
        } else {
            // Check for required token fields
            if (empty($oauth2TokensOptions['access_token'])) {
                $issues[] = 'access_token is missing or empty';
            }
            if (empty($oauth2TokensOptions['refresh_token'])) {
                $issues[] = 'refresh_token is missing or empty';
            }
            if (!isset($oauth2TokensOptions['expires_on'])) {
                $issues[] = 'expires_on timestamp is missing';
            } elseif (!is_numeric($oauth2TokensOptions['expires_on']) || intval($oauth2TokensOptions['expires_on']) <= 0) {
                $issues[] = 'expires_on timestamp is invalid';
            }
        }

        if (!empty($issues)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('[AWeber Plugin] OAuth2 token integrity check failed: ' . implode('; ', $issues));
            }
            return False;
        }
        return True;
    }

    /**
     * Generates an OAuth2 access token from an authorization code.
     *
     * Exchanges the authorization code for access and refresh tokens,
     * then stores them in the database with autoload disabled to prevent
     * interference from database optimization plugins.
     *
     * @param string $authorizeCode The authorization code from the OAuth2 flow.
     * @return array The token response containing access_token, refresh_token, and expires_on.
     */
    public function generateAccessToken($authorizeCode) {
        $aweberOAuth2 = $this->getAWeberOAuth2API();
        $response = $aweberOAuth2->generateAccessToken($authorizeCode);
        if (isset($response['access_token'])) {
            // Retrieved the access token successfully. Store in the DB.
            // Use autoload=false to prevent tokens from being affected by
            // database optimization plugins or other plugins that may clear
            // autoloaded options (fixes OAuth connection persistence issues).
            update_option($this->oauth2TokensOptions, $response, false);
        }
        return $response;
    }

    /**
     * Revokes the OAuth2 access token and removes stored credentials.
     *
     * Calls AWeber's API to revoke the token, then removes the tokens
     * and authorization state from the WordPress database.
     *
     * @return void
     */
    public function revokeAccessToken() {
        $aweber = $this->getAWeberOAuth2API();
        // Revoke the access token from AWeber
        $aweber->revokeAccessToken();
        // Remove the tokens from the Database.
        delete_option($this->oauth2TokensOptions);
        delete_option($this->oauth2AuthorizedOptions);
    }

    public function getAWeberConnection() {
        $adminOptions = get_option($this->adminOptionsName);
        if (isset($adminOptions['access_key'])) {
            // Get the OAuth2 account.
            $account = $this->getAWeberAccount($adminOptions);
        } else {
            // Get OAuth2 account
            $aweber = $this->getAWeberOAuth2API();
            $account = $aweber->getAccount();

            $message = 'Please reconnect your AWeber account.';
            if (isset($account['message']) and $account['error_code'] != '401') {
                $account['message'] = $this->displayCustomErrorMessages($account['error_code'], $account['message'], 1);
            }
            if (strrpos($account['error_'], 'AWeberTokenRefreshException')  !== false or 
                    strrpos($account['error_'], 'AWeberTokenRefreshException') !== false) {
                // Remove the existing connection and try connection to AWeber Again.
                $this->deauthorize();
            }
        }
        return $account;
    }

    public function getAWeberAPI() {
        $adminOptions = get_option($this->adminOptionsName);
        if (isset($adminOptions['access_key'])) {
            return $this->_get_aweber_api($adminOptions['consumer_key'], $adminOptions['consumer_secret']);
        }
        return $this->getAWeberOAuth2API();
    }

    public function handleOAuth2Exception($exc, $dontshowError=0) {
        $error_ = get_class($exc);
        $error_code = $exc->status;
        $description = $exc->getMessage();
        if (stripos($description, 'labs.aweber.com') !== false) {
            // strip labs.aweber.com documentation url from error message
            $description = preg_replace('/http.*$/i', '', $description);
        }

        if (stripos($error_, 'AWeberOAuth')  !== false or
                stripos($error_, 'AWeberTokenRefreshException') !== false) {
            // if the excpetion because of OAuth1 or OAuth2, then Deauthorize
            $this->deauthorize();
        }
        // Output the error message.
        return $this->displayCustomErrorMessages($error_code, $description, $dontshowError);
    }

    function getFormSnippet($account, $options) {
        $this_form = $account->loadFromUrl($options['webform']);
        $attrs = $this_form->attrs();
        if (isset($attrs['components'])) {
            $components = $account->loadFromUrl($this_form->components_collection_link);
            $componentIds = array();
            $options['form_snippet'] = '';
            foreach ($components as $component) {
                $component_form = $account->loadFromUrl($component->web_form_link);
                $componentIds[] = $component_form->id;
                $options['form_snippet'] .= '<div class="AW-Form-'.$component_form->id.'" style="display: none;"></div>';
            };
            $options['form_snippet'] .= '
                <script type="text/javascript">(function(d,s,id) {
                    var js;
                    var fjs = d.getElementsByTagName(s)[0];
                    var cids = [' . implode(',', $componentIds) .'];
                    var mos = [];
                    cids.forEach(function(cid) {
                        mo = new MutationObserver(function(m) {
                            m[0].target.style = "";
                            mos.forEach(function(omo) { omo.disconnect(); });
                        });
                        mo.observe(d.getElementsByClassName("AW-Form-"+cid)[0], {childList: true});
                        mos.push(mo);
                    });
                    if (d.getElementById(id)) return; js = d.createElement(s);
                    js.id = id; js.src = "'.$this->_getWebformJsUrl($this_form).'";
                    fjs.parentNode.insertBefore(js, fjs);
                    }(document, "script", "aweber-wjs-'.(string)wp_rand().'"));
                </script>';
        } else {
            $options['form_snippet'] = '<div class="AW-Form-' . $this_form->id . '"></div>
                <script type="text/javascript">(function(d,s,id) {
                    var js;
                    var fjs = d.getElementsByTagName(s)[0];
                    if (d.getElementById(id)) return; js = d.createElement(s);
                    js.id = id; js.src = "' . $this->_getWebformJsUrl($this_form) . '";
                    fjs.parentNode.insertBefore(js, fjs);
                    }(document, "script", "aweber-wjs-' . (string)wp_rand() . '"));
                </script>';
        }
        return $options;
    }

    function updateWebFormSnippet($options) {
        if (!empty($options['webform'])) {
            $admin_options = get_option($this->adminOptionsName);
            $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

            // Fetch Aweber account, using OAuth1 or OAuth2.
            $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
            if (isset($response['account'])) {
                $options = $this->getFormSnippet($response['account'], $options);
            }
        } else {
            $options['form_snippet'] = '';
        }
        update_option($this->widgetOptionsName, $options);
    }

    /**
        * Print widget settings control in admin panel.
        *
        * Store settings and echo HTML for the widget control.
        * @return void
        */
    function printWidgetControl() {
        if(class_exists('WP_Block_Editor_Context') &&
                    (
                        stripos($_SERVER['REQUEST_URI'], strtolower($this->widgetOptionsName)) !== false
                        || (isset($_GET['rest_route']) && stripos($_GET['rest_route'], strtolower($this->widgetOptionsName)) !== false))
                    ) {
            echo "<p class='aweber-legacy-message' style='font-size: 12px;'>You're using an older version of this widget. Please remove and re-add it.</p>";
        } else {
            ?>
            <div
                id="<?php echo esc_attr($this->widgetOptionsName . '-content'); ?>" 
                class="<?php echo esc_attr($this->widgetOptionsName . '-content'); ?>" style="padding: 10px 0px 10px 0px">
                Please use <b>Block-based Widget Editor</b> or Copy/Paste the Shortcode from <a href="<?php echo admin_url('admin.php?page=aweber_web_form') ?>">Forms</a> page in <b>Block Widget</b> to display a Sign Up form.
            </div>
            <?php
        }
    }

    /**
        * Get Web Form javascript url
        *
        * Returns hosted javascript url of a given form.
        * @param AWeberEntry
        * @return string
        */
    function _getWebformJsUrl($webform) {
        $form_hash = $webform->id % 100;
        $form_hash = (($form_hash < 10) ? '0' : '') . $form_hash;
        $prefix = ($this->_isSplitTest($webform)) ? 'split_' : '';
        return 'https://forms.aweber.com/form/' . $form_hash . '/' . $prefix . $webform->id . '.js';
    }

    function reloadWidgetWebForm() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('manage_options') || !wp_verify_nonce($nonce, 'reload_aweber_cache')) {
            wp_send_json_error('Unauthorized', 403);
        }

        if (isset($_GET[$this->widgetOptionsName])) {
            $options = get_option($this->widgetOptionsName);

            $this->updateWebFormSnippet($options);
            $response = array('status' => 'success', 'message' => 'Cache reloaded successfully');
        } else {
            $response = array('status' => 'error', 'message' => 'You cannot access the API directly.');
        }
        echo json_encode($response);
        $this->_end_response();
    }

    /**
        * Save the analytics tracking preference via AJAX rather than a full
        * options.php form submit, so the Settings page can show a real
        * saving/saved state on the button instead of a full page reload.
        */
    /**
        * Analytics event tracking preference, 'ON' or 'OFF'.
        *
        * Stored in its own option: requests that write the whole widget options
        * array from a stale copy could otherwise restore an earlier value.
        * Sites that saved it before 7.4.0 fall back to the widget options key.
        */
    public function getAnalyticsTrackingPreference() {
        $value = get_option('aweber_universal_script_tracking_enabled');
        if ($value === 'ON' || $value === 'OFF') {
            return $value;
        }
        $options = get_option($this->widgetOptionsName);
        return (is_array($options) && isset($options['aweber_universal_script_tracking_enabled'])
            && $options['aweber_universal_script_tracking_enabled'] === 'OFF') ? 'OFF' : 'ON';
    }

    function saveAnalyticsTrackingPreference() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        if (!current_user_can('manage_options') || !wp_verify_nonce($nonce, 'aweber_save_analytics_tracking')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $enabled = (isset($_POST['enabled']) && $_POST['enabled'] === 'ON') ? 'ON' : 'OFF';

        update_option('aweber_universal_script_tracking_enabled', $enabled);

        echo json_encode(array('status' => 'success', 'enabled' => $enabled));
        $this->_end_response();
    }

    /**
     * Log an AWeber SDK exception and build the plugin's JSON error response.
     *
     * Auth errors always go through handleOAuth2Exception, so every call site deauthorizes the same way.
     * With $requestScoped, other errors omit error_code so the page shows them inline (see handleAPIError in JS).
     */
    private function buildApiErrorResponse($exc, $path, $requestScoped = false) {
        $status = isset($exc->status) ? $exc->status : '';
        // handleOAuth2Exception reads $exc->status, which not every AWeberException defines.
        $exc->status = $status;
        error_log(sprintf('AWeber API error: %s status=%s path=%s message=%s',
            get_class($exc), $status, $path, $exc->getMessage()));
        $response = array(
            'status' => 'error',
            'message' => $this->handleOAuth2Exception($exc, 1),
        );
        // displayCustomErrorMessages hides 400 errors other than invalid_request; show the API description instead.
        if ($requestScoped && $response['message'] === '' && (string) $status === '400') {
            $response['message'] = 'An unexpected error occurred. (400) ' . trim(preg_replace('/http.*$/i', '', $exc->getMessage()));
        }
        $isAuthError = (string) $status === '401'
            || stripos(get_class($exc), 'AWeberOAuth') !== false
            || stripos(get_class($exc), 'AWeberTokenRefreshException') !== false;
        if (!$requestScoped || $isAuthError) {
            $response['error_code'] = $status;
            $response['redirect'] = admin_url('admin.php?page=aweber.php');
        }
        return $response;
    }

    function getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions){
        // Check if the token exists, if not return the error message.
        if (!$this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
            return array(
                'status' => 'error',
                'message' => 'Please reconnect your AWeber account.'
            );
        }

        $errorCode = $description = '';
        try {
            $aweber = $this->getAWeberAPI();
            // Get the active OAuth1 or OAuth2 connection.
            if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                $account = $aweber->getAccount();
            } else {
                $account = $aweber->getAccount(
                    $pluginAdminOptions['access_key'], $pluginAdminOptions['access_secret']);
            }
            // API is called, just to make sure that the connection with the AWeber exists.
            $webforms = $account->getWebForms();
        } catch (AWeberException $exc) {
            // Exception raised while getting the AWeber account.
            $error = $this->buildApiErrorResponse($exc, 'getAccount');
            $errorCode = $error['error_code'];
            $description = $error['message'];
            $account = null;
        } catch (\Exception $exc) {
            $description = $exc->getMessage();
            $account = null;
        } catch (\Throwable $exc) {
            $description = $exc->getMessage();
            $account = null;
        }

        if (!$account) {
            // if its an OAuth2 error. then only display reconnect message.
            // When the OAuth2 connection is disconnected on the AWeber account.
            // Then the getAccount returns 400 (invalid_request)
            if ($errorCode == '401' || $errorCode == '400'):
                $description = 'Please reconnect your AWeber Account';
            endif;
            return array(
                'status' => 'error',
                'redirect' => admin_url('admin.php?page=aweber.php'),
                'message' => $description,
                'error_code' => $errorCode
            );
        }
        return array('account' => $account);
    }

    public function getAweberLists() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        $is_capable = current_user_can('edit_posts') || current_user_can('edit_pages');
        $valid_nonce = wp_verify_nonce($nonce, 'get_aweber_lists') || wp_verify_nonce($nonce, 'get_aweber_lists_for_elementor');
        if (!$is_capable || !$valid_nonce) {
            wp_send_json_error('Unauthorized', 403);
        }

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (isset($response['account'])) {
            // Get the AWeber account reference
            $account = $response['account'];

            $lists = array();
            foreach ($account->lists as $list) {
                array_push($lists, array('list_id'  => $list->id, 'list_name' => $list->name));
            }
            $response = array('status' => 'success', 'lists' => $lists);
        }

        echo json_encode($response);
        $this->_end_response();
    }

    function getAWeberCustomFields() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        $is_capable = current_user_can('edit_posts') || current_user_can('edit_pages');
        if (!$is_capable || !wp_verify_nonce($nonce, 'get_aweber_custom_fields')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $response = array('status' => 'error', 'message' => 'Please reconnect your AWeber account.');

        $pluginAdminOptions = get_option($this->adminOptionsName);
        $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
        // Fetch Aweber account, using OAuth1 or OAuth2.
        $response = $this->getAWeberAccount($pluginAdminOptions, $oauth2TokensOptions);
        if (isset($response['account'])) {
            // Get AWeber accout reference
            $account = $response['account'];
            $fields = array();

            $custom_field_url = '/accounts/' . $account->id . '/lists/' . $_GET['list_id'] . '/custom_fields';
            $custom_fields = $account->loadFromUrl($custom_field_url);
            foreach ($custom_fields->data['entries'] as $field) {
                array_push($fields, $field['name']);
            }
            $response = array('status' => 'success', 'custom_fields' => $fields);
        }
        echo json_encode($response);
        $this->_end_response();
    }

    function aweberShortcodeHandler($attr) {
        if (empty($attr['formid'])) {
            return "Form Id not found. Please copy paste the correct shortcode text.";
        }
        if (empty($attr['listid'])) {
            return "List Id not found. Please copy paste the correct shortcode text.";
        }
        // split_tests is no longer offered in the pickers, but saved shortcodes must keep rendering.
        if (empty($attr['formtype']) || ($attr['formtype'] != 'webform' && $attr['formtype'] != 'split_tests')) {
            return "Form Type not found. Please copy paste the correct shortcode text.";
        }

        $option_name = $attr['listid'] . '-' . $attr['formid'];
        $options = get_option($option_name);
        if (empty($options['form_snippet'])) {
            $admin_options = get_option($this->adminOptionsName);
            $oauth2TokensOptions = get_option($this->oauth2TokensOptions);

            // Fetch Aweber account, using OAuth1 or OAuth2.
            $response = $this->getAWeberAccount($admin_options, $oauth2TokensOptions);
            if (!isset($response['account'])) {
                return $this->messages['auth_error'];
            }
            // Get the AWeber account reference.
            $account = $response['account'];

            $webform = '/accounts/' . $account->id . '/lists/' . $attr['listid'] . '/web_forms/' . $attr['formid'];
            if ($attr['formtype'] == 'split_tests') {
                $webform = '/accounts/' . $account->id . '/lists/' . $attr['listid'] . '/web_form_split_tests/' . $attr['formid'];
            }

            $options = array(
                'list'      => $attr['listid'],
                'webform'   => $webform,
                'form_snippet'  => ''
            );

            try{
                $options = $this->getFormSnippet($account, $options);
            } catch (AWeberAPIException $e) {
                return "AWeber Exception Occurred: " . $e->type;
            }
            if ($this->persistFormSnippets) {
                update_option($option_name, $options, false);
            }
        }

        return '<!-- AWeber for WordPress ' . AWEBER_PLUGIN_VERSION . ' -->' . $options['form_snippet'];
    }

    /**
        * Live form preview for the Gutenberg block's Inspector sidebar - reuses
        * aweberShortcodeHandler() directly so the editor preview is guaranteed
        * to render identically to what the shortcode actually outputs on the
        * front end, rather than a second, potentially-drifting implementation.
        */
    public function getAWeberFormPreview() {
        $nonce = isset($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        $is_capable = current_user_can('edit_posts') || current_user_can('edit_pages');
        if (!$is_capable || !wp_verify_nonce($nonce, 'get_aweber_form_preview')) {
            wp_send_json_error('Unauthorized', 403);
        }

        $listid = isset($_GET['listid']) && is_string($_GET['listid']) ? $_GET['listid'] : '';
        $formid = isset($_GET['formid']) && is_string($_GET['formid']) ? $_GET['formid'] : '';
        if (!ctype_digit($listid) || !ctype_digit($formid)) {
            wp_send_json_error(array('message' => 'Invalid list or form id.'), 400);
        }

        // Browsing forms in the editor must not add a wp_options row per form.
        $this->persistFormSnippets = false;
        $html = $this->aweberShortcodeHandler(array(
            'listid'    => $listid,
            'formid'    => $formid,
            'formtype'  => 'webform',
        ));

        // aweberShortcodeHandler returns plain-text messages on failure.
        if (strpos($html, '<!-- AWeber for WordPress') !== 0) {
            wp_send_json_error(array('message' => wp_strip_all_tags($html)), 502);
        }

        wp_send_json_success(array('html' => $html));
    }

    /**
        * Display name for a web form.
        *
        * Forms built with AWeber's AI/universal builder can come back from the
        * API with an empty name, which otherwise renders as a blank, unclickable
        * row in every form picker (Forms screen, TinyMCE, Elementor, Gutenberg
        * block, classic widget control).
        *
        * @param string $name Raw form name from the API, possibly empty.
        * @param string $form_id Form id, used to keep the fallback distinguishable.
        * @return string
        */
    function _displayFormName($name, $form_id) {
        $name = trim((string) $name);
        return $name !== '' ? $name : 'Untitled form (' . $form_id . ')';
    }

    /**
        * Is the web form active?
        *
        * An unpublished form has is_active false and no form script, so its
        * embed URL returns 404. A form without the is_active field is active.
        * @param AWeberEntry
        * @return bool
        */
    function _isWebformActive($webform) {
        $data = $webform->data;
        return !is_array($data) || !array_key_exists('is_active', $data) || $data['is_active'] !== false;
    }

    /**
        * Is a split test?
        *
        * Returns whether form object is a splittest.
        * @param AWeberEntry
        * @return bool
        */
    function _isSplitTest($webform) {
        return $webform->type == 'web_form_split_test';
    }

    function _end_response() {
        die();
    }

    /**
        * Get web form snippet
        *
        * Retrieve webform snippet to be inserted in blog page.
        * @return string
        */
    function getWebformSnippet() {
        $options = get_option($this->widgetOptionsName);
        return $options['form_snippet'];
    }

    function getAllowedTags() {
        return array_merge(wp_kses_allowed_html('post'), array(
            'svg'   => array(
                'class'           => true,
                'aria-hidden'     => true,
                'aria-labelledby' => true,
                'role'            => true,
                'xmlns'           => true,
                'width'           => true,
                'height'          => true,
                'viewbox'         => true
            ),
            'g'     => array( 'fill' => true ),
            'title' => array( 'title' => true ),
            'path'  => array( 
                'd'               => true, 
                'fill'            => true  
            ),
            'style' => array(
              'type' => 'text/css',
            ),
            'script' => array(
              'type' => 'text/javascript',
              'src' => true,
            ),
        ));
    }
}
?>
