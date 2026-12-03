<?php
    use AWeberWebFormPluginNamespace as AWeberWebformPluginAlias;
?>

<div class="aweber-wrapper">
    <form name="aweber_subscribers_form" class="aweber-subscribers-form" method="post" action="options.php">
        <?php wp_nonce_field('update-options'); ?>

        <?php
            settings_fields('AWeberWebformOauth');

            $pluginAdminOptions = get_option($this->adminOptionsName);
            $options = get_option($this->widgetOptionsName);
            $oauth2TokensOptions = get_option($this->oauth2TokensOptions);
            $account = $lists = null;
            $error = null;
            $changes_saved = False;

            if (get_option('aweber_subscribers_option_submitted') == 'TRUE') {
                if (get_option('aweber_comment_checkbox_toggle') == 'ON') {
                    if (get_option('aweber_comment_subscriber_listid') == 'FALSE') {
                        echo wp_kses_post($this->messages['no_list_selected']);
                        $error = True;
                    }
                }

                if (get_option('aweber_registration_checkbox_toggle') == 'ON') {
                    if (get_option('aweber_register_subscriber_listid') == 'FALSE' && !$error) {
                        echo wp_kses_post($this->messages['no_list_selected']);
                        $error = True;
                    }
                }

                if (!$error) {
                    $options['create_subscriber_comment_checkbox'] = get_option('aweber_comment_checkbox_toggle');
                    $options['create_subscriber_registration_checkbox'] = get_option('aweber_registration_checkbox_toggle');
                    $options['aweber_register_subscriber_listid'] = get_option('aweber_register_subscriber_listid');
                    $options['aweber_comment_subscriber_listid'] = get_option('aweber_comment_subscriber_listid');
                    $options['aweber_comment_subscriber_tags'] = get_option('aweber_comment_subscriber_tags');
                    $options['aweber_register_subscriber_tags'] = get_option('aweber_register_subscriber_tags');

                    if (get_option('aweber_comment_checkbox_toggle') == 'ON' && strlen(get_option('aweber_comment_subscriber_text')) < 7) {
                        echo wp_kses_post($this->messages['signup_text_too_short']);
                    } else if (get_option('aweber_registration_checkbox_toggle') == 'ON' && strlen(get_option('aweber_register_subscriber_text')) < 7) {
                        echo wp_kses_post($this->messages['signup_text_too_short']);
                    } else {
                        $options['aweber_comment_subscriber_text']  = get_option('aweber_comment_subscriber_text');
                        $options['aweber_register_subscriber_text'] = get_option('aweber_register_subscriber_text');
                    }
                    update_option($this->widgetOptionsName, $options);

                    $changes_saved = True;
                }

                update_option('aweber_subscribers_option_submitted', 'FALSE');
            }

            if ($this->doAWeberTokenExists($pluginAdminOptions, $oauth2TokensOptions)) {
                try {
                    $aweber = $this->getAWeberAPI();
                    if (get_class($aweber) == 'AWeberWebFormPluginNamespace\AWeberOAuth2API') {
                        $account = $aweber->getAccount();
                    } else {
                        $account = $aweber->getAccount(
                            $pluginAdminOptions['access_key'], $pluginAdminOptions['access_secret']);
                    }
                    $lists = $account->lists;
                } catch (AWeberWebformPluginAlias\AWeberException $exc) {
                    $this->handleOAuth2Exception($exc);
                    $account = null;
                }
            }
        ?>

        <div class="aweber-body-wrapper">
            <?php if (!$account): ?>
                <div class="aweber-body">
                    <?php $this->add_alert_message_html('negative', 'Please reconnect to AWeber Account'); ?>
                </div>
            <?php else: ?>
                <div class="aweber-body">
                    <div class="aweber-page-header">
                        <h1>Subscribers</h1>
                        <p>Automatically add subscribers when visitors comment or register on your site.</p>
                    </div>

                    <?php if ($changes_saved): ?>
                        <?php $this->add_alert_message_html('positive', 'Your subscriber settings were saved successfully.'); ?>
                    <?php endif; ?>

                    <div class="aweber-two-col-cards">
                    <div class="aweber-card">
                        <div class="aweber-card-toggle-row">
                            <div class="aweber-card-toggle-text">
                                <h3 id="aweber-subscribe-commenters-label">Subscribe your commenters</h3>
                                <p>Signup checkbox on your comment form.</p>
                            </div>
                            <label class="aweber-switch" for="aweber-create-subscriber-comment-checkbox">
                                <input type="checkbox" name="aweber_comment_checkbox" id="aweber-create-subscriber-comment-checkbox"
                                aria-labelledby="aweber-subscribe-commenters-label"
                                <?php echo ($options['create_subscriber_comment_checkbox'] == 'ON') ? 'checked="checked"' : ''; ?>  value="">
                                <span class="aweber-switch-slider" aria-hidden="true"></span>
                            </label>
                        </div>

                        <div id="aweber-create-subscriber-comment-config" class="aweber-card-detail" style="<?php echo ($options['create_subscriber_comment_checkbox'] == 'ON') ? '': 'display: none;'; ?>">
                            <div class="aweber-field aweber-subscribe-list-field">
                                <label for="aweber-comment-subscriber-list">Add subscribers to</label>
                                <?php if (!empty($lists)): ?>
                                    <select id="aweber-comment-subscriber-list" class="aweber-form-text <?php echo esc_attr($this->widgetOptionsName); ?>-comment-list">
                                        <option value="FALSE">Select a list</option>
                                        <?php foreach ($lists as $list): ?>
                                            <option value="<?php echo esc_attr($list->id); ?>"
                                                <?php echo ($list->id == $options['aweber_comment_subscriber_listid']) ? ' selected="selected"' : ""; ?>>
                                                <?php echo esc_html($list->name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <p class="aweber-field-help">This AWeber account does not currently have any lists.</p>
                                <?php endif; ?>
                            </div>
                            <div class="aweber-field-grid">
                                <div class="aweber-field">
                                    <label for="aweber-comment-subscriber-input">Checkbox label</label>
                                    <input type="text" placeholder="Sign up for our newsletter" id="aweber-comment-subscriber-input" value="<?php echo esc_attr($options['aweber_comment_subscriber_text']);?>" class="aweber-form-text" />
                                    <p class="aweber-field-help">Visitors see this text next to the opt-in checkbox.</p>
                                </div>
                                <div class="aweber-field">
                                    <label for="aweber-comment-subscriber-tags-input">Add Tags <small>(separate tags with commas)</small></label>
                                    <input type="text" placeholder="Add Tags" id="aweber-comment-subscriber-tags-input" value="<?php echo esc_attr($options['aweber_comment_subscriber_tags']);?>" class="aweber-form-text" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="aweber-card">
                        <div class="aweber-card-toggle-row">
                            <div class="aweber-card-toggle-text">
                                <h3 id="aweber-subscribe-registration-label">Subscribe your new members</h3>
                                <p>Signup checkbox on your registration form.</p>
                            </div>
                            <label class="aweber-switch" for="aweber-create-subscriber-registration-checkbox">
                                <input type="checkbox" name="aweber_registration_checkbox" id="aweber-create-subscriber-registration-checkbox"
                                aria-labelledby="aweber-subscribe-registration-label"
                                <?php echo ($options['create_subscriber_registration_checkbox'] == 'ON') ? 'checked="checked"' : ''; ?> value="">
                                <span class="aweber-switch-slider" aria-hidden="true"></span>
                            </label>
                        </div>

                        <div id="aweber-create-subscriber-registration-config" class="aweber-card-detail" style="<?php echo ($options['create_subscriber_registration_checkbox'] == 'ON') ? '': 'display: none;'; ?>">
                            <div class="aweber-field aweber-subscribe-list-field">
                                <label for="aweber-register-subscriber-list">Add subscribers to</label>
                                <?php if (!empty($lists)): ?>
                                    <select id="aweber-register-subscriber-list" class="aweber-form-text <?php echo esc_attr($this->widgetOptionsName); ?>-register-list">
                                        <option value="FALSE">Select a list</option>
                                        <?php foreach ($lists as $list): ?>
                                            <option value="<?php echo esc_attr($list->id); ?>"
                                                <?php echo ($list->id == $options['aweber_register_subscriber_listid']) ? ' selected="selected"' : ""; ?>>
                                                <?php echo esc_html($list->name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <p class="aweber-field-help">This AWeber account does not currently have any lists.</p>
                                <?php endif; ?>
                            </div>
                            <div class="aweber-field-grid">
                                <div class="aweber-field">
                                    <label for="aweber-register-subscriber-input">Checkbox label</label>
                                    <input type="text" placeholder="Sign up for our newsletter" id="aweber-register-subscriber-input" value="<?php echo esc_attr($options['aweber_register_subscriber_text']);?>" class="aweber-form-text" />
                                    <p class="aweber-field-help">Visitors see this text next to the opt-in checkbox.</p>
                                </div>
                                <div class="aweber-field">
                                    <label for="aweber-register-subscriber-tags-input">Add Tags <small>(separate tags with commas)</small></label>
                                    <input type="text" placeholder="Add Tags" id="aweber-register-subscriber-tags-input" value="<?php echo esc_attr($options['aweber_register_subscriber_tags']);?>" class="aweber-form-text" />
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>

                    <p class="submit aweber-save-row">
                        <input type="submit" id="aweber-subscribers-save-button" class="aweber-btn aweber-btn-success aweber-btn-save" value="Save changes" />
                    </p>

                    <input type="hidden" id="aweber-settings-hidden-comment-subscriber-listid"
                        name="aweber_comment_subscriber_listid" value="<?php echo esc_attr($options['aweber_comment_subscriber_listid']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-register-subscriber-listid"
                        name="aweber_register_subscriber_listid" value="<?php echo esc_attr($options['aweber_register_subscriber_listid']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-comment-checkbox-value"
                        name="aweber_comment_checkbox_toggle" value="<?php echo esc_attr($options['create_subscriber_comment_checkbox']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-registration-checkbox-value"
                        name="aweber_registration_checkbox_toggle" value="<?php echo esc_attr($options['create_subscriber_registration_checkbox']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-comment-tags"
                        name="aweber_comment_subscriber_tags" value="<?php echo esc_attr($options['aweber_comment_subscriber_tags']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-register-tags"
                        name="aweber_register_subscriber_tags" value="<?php echo esc_attr($options['aweber_register_subscriber_tags']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-comment-text-value"
                        name="aweber_comment_subscriber_text" value="<?php echo esc_attr($options['aweber_comment_subscriber_text']);?>" />
                    <input type="hidden" id="aweber-settings-hidden-register-text-value"
                        name="aweber_register_subscriber_text" value="<?php echo esc_attr($options['aweber_register_subscriber_text']);?>" />
                    <input type="hidden" name="aweber_subscribers_option_submitted" value="TRUE" />
                    <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr(admin_url('admin.php?page=aweber_subscribers')); ?>" />
                </div>
            <?php endif; ?>
        </div>
    </form>
</div>
