<?php

namespace rzpSubscriptionButton\rzpSubscriptionButton;
require_once __DIR__.'/../../../razorpay-sdk/Razorpay.php';
use Razorpay\Api\Api;

if (!defined('ABSPATH'))
{
    header('Status: 403 Forbidden');
    header('HTTP/1.1 403 Forbidden');

    return;
}

use VisualComposer\Framework\Container;
use VisualComposer\Framework\Illuminate\Support\Module;
use VisualComposer\Helpers\Traits\EventsFilters;
use VisualComposer\Helpers\Traits\WpFiltersActions;

class RzpSubscriptionButtonController extends Container implements Module
{
    use EventsFilters;
    use WpFiltersActions;

    /**
     * Name of the editor variable that carries the button dropdown options
     * (referenced as "global" in this element's settings.json).
     */
    const EDITOR_VARIABLE = 'rzpSubscriptionBtn';
    public function __construct()
    {
        if (!defined('VCV_SUBSCRIPTION_BUTTON'))
        {
            $this->addFilter(
                'vcv:editor:variables vcv:editor:variables/rzpSubscriptionButton',
                'getVariables'
            );
            define('VCV_SUBSCRIPTION_BUTTON', true);
        }
    }
    /**
     * @param $variables
     * @param $payload
     *
     * @return array
     */
    protected function getVariables($variables)
    {
        // The editor is open to anyone who can edit posts, but the button
        // inventory is merchant data that the admin pages restrict to
        // administrators. Apply the same restriction here.
        $capability = apply_filters('rzp_vc_button_list_capability', 'manage_options');

        if (!is_string($capability) or $capability === '')
        {
            $capability = 'manage_options';
        }

        if (!current_user_can($capability))
        {
            $variables[] = [
                'key' => self::EDITOR_VARIABLE,
                'value' => [
                    ['label' => __('You do not have permission to list Razorpay buttons', 'razorpay'), 'value' => 0],
                ],
            ];

            return $variables;
        }

        $buttonData = $this->get_subscription_buttons();
        $subscriptionButtons = [];
        $subscriptionButtons[] = ['label' => __('Select subscription button', 'razorpay'), 'value' => 0];
        if ($buttonData)
        {
            foreach ($buttonData['items'] as $item)
            {
                $subscriptionButtons[] = [
                    'label' => $item['title'],
                    'value' => $item['id'],
                ];
            }
        }
        else
        {
            $subscriptionButtons = [
                ['label' => __('No Subscription buttons found', 'razorpay'), 'value' => 0],
            ];
        }
        $variables[] = [
            'key' => self::EDITOR_VARIABLE,
            'value' => $subscriptionButtons,
        ];

        return $variables;
    }

    /**
     * @return mixed
     */
    public function get_subscription_buttons()
    {
        $api = $this->get_razorpay_api_instance();

        try
        {
            return $items = $api->paymentPage->all(
                [
                    'view_type' => 'subscription_button',
                    "status" => 'active',
                    'count'=> 100
                ]
            );
        }
        catch (\Exception $e)
        {
            $message = $e->getMessage();

            wp_die('<div class="error notice">
                <p>RAZORPAY ERROR: Subscription button fetch failed with the following message: '.esc_html($message).'</p>
             </div>');
        }
    }

    /**
     * Initialize razorpay api instance
     **/
    public function get_razorpay_api_instance()
    {
        $key = get_option('key_id_field');

        $secret = get_option('key_secret_field');

        if (empty($key) === false and empty($secret) === false)
        {
            return new Api($key, $secret);
        }

        wp_die('<div class="error notice">
                            <p>RAZORPAY ERROR: Subscription button fetch failed.</p>
                         </div>');
    }
}
