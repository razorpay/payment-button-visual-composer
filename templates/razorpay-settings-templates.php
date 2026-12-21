<?php

class RZP_Payment_Button_Visual_Composer_Templates
{
    /**
     * Set while a settings form submission is being saved: did the key id change?
     */
    protected $keyIdChanged = false;

    /**
     * Guards against reporting the kept-secret warning more than once per request.
     */
    protected $keptSecretWarned = false;

    /**
     * Generates admin page options using Settings API
    **/
    function razorpaySettings()
    {
        // The secret is only needed when this plugin calls the Razorpay API
        // from the admin: keep it out of the options WordPress loads into
        // memory on every request.
        if (function_exists('wp_set_option_autoload'))
        {
            wp_set_option_autoload('key_secret_field', false);
        }

		settings_errors();
		
        echo
            '<div class="wrap">
                <h2>Razorpay Payment Button Settings</h2>
                <form action="options.php" method="POST">';

                    settings_fields('razorpay_fields');
                    do_settings_sections('razorpay_sections');
                    submit_button();

        echo
                '</form>
            </div>';
    }

    /**
     * Uses Settings API to create fields
    **/
    function displayOptions()
    {
        add_settings_section('razorpay_fields', 'Edit Settings', array($this, 'displayHeader'), 'razorpay_sections');

        $settings = $this->get_settings();

        foreach ($settings as $settingField => $settingName)
        {
            $displayMethod = $this->get_display_setting_method($settingField);

            add_settings_field(
                $settingField,
                $settingName,
                array(
                    $this,
                    $displayMethod
                ),
                'razorpay_sections',
                'razorpay_fields'
            );

            register_setting('razorpay_fields', $settingField, array($this, $this->get_sanitize_setting_method($settingField)));
        }
    }

    /**
     * Settings page header
    **/
    function displayHeader()
    {
        $header = '<p>Razorpay is an online payment gateway for India with transparent pricing, seamless integration and great support</p>';

        echo $header;
    }

    /**
     * Key ID field of settings page
    **/
    function displayKeyID()
    {
        $default = esc_attr(get_option('key_id_field'));

        $keyID = <<<EOT
<input type="text" name="key_id_field" id="key_id" size="35" value="{$default}" /><br>
<label for ="key_id">The key Id and key secret can be generated from "API Keys" section of Razorpay Dashboard. Use test or live for test or live mode.</label>
EOT;

        $allowed_tags = array(
            'br' => array(),
            'input' => array(
                'type' => array(),
                'name' => array(),
                'id' => array(),
                'size' => array(),
                'value' => array(),
            ),
            'label' => array(
                'for' => array()
            ),
        );
        echo wp_kses($keyID, $allowed_tags);
    }

    /**
     * Key secret field of settings page
    **/
    function displayKeySecret()
    {
        // The stored secret is never sent back to the browser. The field is
        // left empty, and an empty submission keeps the saved secret.
        $hasSecret = !empty(get_option('key_secret_field'));
        $placeholder = $hasSecret ? esc_attr__('Saved. Enter a new secret to replace it', 'razorpay') : '';
        $remove = '';

        if ($hasSecret)
        {
            $removeLabel = esc_html__('Remove the saved secret', 'razorpay');
            $remove = '<br><input type="checkbox" name="key_secret_field_remove" id="key_secret_remove" value="1" /> <label for="key_secret_remove">' . $removeLabel . '</label>';
        }

        $keySecret = <<<EOT
<input type="password" name="key_secret_field" id="key_secret" size="35" value="" placeholder="{$placeholder}" autocomplete="new-password" /><br>
<label for ="key_secret">The key Id and key secret can be generated from "API Keys" section of Razorpay Dashboard. Use test or live for test or live mode.</label>{$remove}
EOT;

        $allowed_tags = array(
            'br' => array(),
            'input' => array(
                'type' => array(),
                'name' => array(),
                'id' => array(),
                'size' => array(),
                'value' => array(),
                'placeholder' => array(),
                'autocomplete' => array(),
            ),
            'label' => array(
                'for' => array()
            ),
        );
        echo wp_kses($keySecret, $allowed_tags);
    }

    protected function get_settings()
    {
        $settings = array(
            'key_id_field'         => 'Key_id',
            'key_secret_field'     => 'Key_secret'
        );

        return $settings;
    }

    /**
     * Sanitizes the key id before it is saved
     **/
    function sanitizeKeyId($value)
    {
        $value = is_string($value) ? sanitize_text_field($value) : '';

        // Runs before the new value is stored, so the option still holds the old one.
        $this->keyIdChanged = ($value !== (string) get_option('key_id_field', ''));

        return $value;
    }

    /**
     * Sanitizes the key secret before it is saved. The settings form never
     * shows the saved secret, so an empty submission means "keep it" unless
     * the "Remove the saved secret" box is ticked.
     **/
    function sanitizeKeySecret($value)
    {
        $value = is_string($value) ? sanitize_text_field($value) : '';

        if ($value !== '')
        {
            return $value;
        }

        $stored = (string) get_option('key_secret_field', '');

        // Only honoured for this plugin's own settings form; options.php has
        // already verified its nonce and capability by the time this runs.
        $fromSettingsForm = (isset($_POST['option_page']) and $_POST['option_page'] === 'razorpay_fields');

        if ($fromSettingsForm and !empty($_POST['key_secret_field_remove']))
        {
            return '';
        }

        if ($fromSettingsForm and $this->keyIdChanged and $stored !== '' and $this->keptSecretWarned === false)
        {
            $this->keptSecretWarned = true;

            add_settings_error(
                'key_secret_field',
                'rzp_vc_secret_kept',
                __('Settings saved. The Key Id changed but no new Key Secret was entered, so the previously saved secret was kept. If it does not belong to the new Key Id, Razorpay requests will fail until you enter the matching secret.', 'razorpay'),
                'warning'
            );
        }

        return $stored;
    }

    protected function get_sanitize_setting_method($settingsField)
    {
        return ($settingsField === 'key_secret_field') ? 'sanitizeKeySecret' : 'sanitizeKeyId';
    }

    protected function get_display_setting_method($settingsField)
    {
        $settingsField = ucwords($settingsField);

        $fieldWords = explode('_', $settingsField);

        array_pop($fieldWords);

        return 'display' . implode('', $fieldWords);
    }
}
