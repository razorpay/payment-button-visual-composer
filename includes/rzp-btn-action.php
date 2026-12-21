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
        // admin_post_* fires for any logged-in user, so enforce the same
        // capability that gates the plugin's admin pages.
        if (!current_user_can(RZP_VC_CAPABILITY))
        {
            wp_die('You do not have sufficient permissions to perform this action.', 403);
        }

        check_admin_referer('rzp_btn_visual_composer_action');

        $btn_id = isset($_POST['btn_id']) ? sanitize_text_field(wp_unslash($_POST['btn_id'])) : '';
        $action = isset($_POST['btn_action']) ? sanitize_text_field(wp_unslash($_POST['btn_action'])) : '';
        $type = (isset($_POST['type']) and $_POST['type'] === 'subscription') ? 'subscription' : 'payment';
        $paged = isset($_POST['paged']) ? absint($_POST['paged']) : 1;

        // The id is placed in the API request path: accept only id characters,
        // never path separators, traversal sequences, '#', '?' or '%'.
        if (preg_match('/^[A-Za-z0-9_]+$/', $btn_id) !== 1)
        {
            wp_die('Invalid button id.', 400);
        }

        $page_url = add_query_arg(
            array(
                'page'  => 'rzp_button_view_visual_composer',
                'btn'   => $btn_id,
                'type'  => $type,
                'paged' => $paged,
            ),
            admin_url('admin.php')
        );

        try
        {
            if ($action === 'activate')
            {
                $this->api->paymentPage->activate($btn_id);
            }
            elseif ($action === 'deactivate')
            {
                $this->api->paymentPage->deactivate($btn_id);
            }
            else
            {
                wp_die('Invalid action.', 400);
            }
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
        wp_safe_redirect($page_url);
        exit;
    }
}
