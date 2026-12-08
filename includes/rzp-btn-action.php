<?php

use Razorpay\Api\Api;
use Razorpay\Api\Errors;
use Razorpay\PaymentButtonVisualComposer\Errors as BtnErrors;

/**
 * Class RZP_Button_Action_SiteOrigin
 */
class RZP_Button_Action_Visual_Composer
{
    public function __construct()
    {
        $this->razorpay = new RZP_VC_Payment_Button_Loader();

        $this->api = $this->razorpay->get_razorpay_api_instance();
    }

    /**
     * Updates the button status
    **/
    function process()
    {
        // admin_post_* runs for any logged-in user and any cross-site form post,
        // so check both the capability and the nonce before touching the
        // merchant's buttons with the stored API keys.
        if (! current_user_can('manage_options'))
        {
            wp_die(esc_html__('You do not have permission to change Razorpay buttons.'), '', array('response' => 403));
        }

        check_admin_referer('rzp_btn_visual_composer_action', 'rzp_btn_nonce');

        $btn_id = isset($_POST['btn_id']) ? sanitize_text_field(wp_unslash($_POST['btn_id'])) : '';
        $action = isset($_POST['btn_action']) ? sanitize_text_field(wp_unslash($_POST['btn_action'])) : '';
        $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
        $type = isset($_POST['type']) ? sanitize_text_field(wp_unslash($_POST['type'])) : '';

        // $action is used as a method name on the SDK object; only allow the two button actions.
        if ($btn_id === '' or ! in_array($action, array('activate', 'deactivate'), true))
        {
            wp_die(esc_html__('Invalid button action.'), '', array('response' => 400));
        }

        if (! in_array($type, array('payment', 'subscription'), true))
        {
            $type = '';
        }

        $page_url = add_query_arg(
            array(
                'page'  => 'rzp_button_view_visual_composer',
                'btn'   => rawurlencode($btn_id),
                'type'  => $type,
                'paged' => $paged,
            ),
            admin_url('admin.php')
        );

        try
        {
            $this->api->paymentPage->$action($btn_id);
        }
        catch (Exception $e)
        {
            $message = $e->getMessage();

            throw new Errors\Error(
                $message,
                BtnErrors\Payment_Button_VisualComposer_Error_Code::API_PAYMENT_BUTTON_ACTION_FAILED,
                400
            );
        }
        wp_redirect($page_url);
    }
}
