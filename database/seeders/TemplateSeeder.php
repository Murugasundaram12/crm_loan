<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'template_name'   => 'Erixoncrm1',
                'dlt_template_id' => '1477179143805707042',
                'title'           => 'Enquiry Acknowledgement',
                'content'         => "Hi {#alp#}, thanks for showing interest in Erixon Network's {#alp#}. Our team will call you shortly with details.{#cbn#}",
            ],
            [
                'template_name'   => 'Erixoncrm2',
                'dlt_template_id' => '1477179143814234664',
                'title'           => 'Missed Call / Unable to Connect',
                'content'         => "Hi {#alp#}, this is Erixon Network. We tried reaching you but couldn't connect. We will try again soon, or you can call us on {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm3',
                'dlt_template_id' => '1477179143822618188',
                'title'           => 'Quotation Sent',
                'content'         => "Hi {#alp#}, Erixon Network has sent the quotation to your contact/email. Please review it. For any questions, call us on {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm4',
                'dlt_template_id' => '1477179143834943694',
                'title'           => 'Order Confirmation',
                'content'         => "Hi {#alp#}, thank you for your order with Erixon Network. We will begin processing it shortly.",
            ],
            [
                'template_name'   => 'Erixoncrm5',
                'dlt_template_id' => '1477179143845312828',
                'title'           => 'Re-engagement (Inactive Lead)',
                'content'         => "Hi {#alp#}, it's been a while since we connected with Erixon Network. Still interested in {#alp#}? Call us on {#cbn#} whenever you're ready.",
            ],
            [
                'template_name'   => 'Erixoncrm6',
                'dlt_template_id' => '1477179143860342927',
                'title'           => 'Lead Closure / Thank You for Considering',
                'content'         => "Hi {#alp#}, thanks for considering Erixon Network. If your requirements change in the future, we'd love to assist you again. All the best.",
            ],
            [
                'template_name'   => 'Erixoncrm7',
                'dlt_template_id' => '1477179143871805101',
                'title'           => 'Gentle Follow-Up',
                'content'         => "Hi {#alp#}, this is a gentle follow-up from Erixon Network regarding our earlier discussion. We will call you shortly. Thank you.",
            ],
            [
                'template_name'   => 'Erixoncrm8',
                'dlt_template_id' => '1477179143879332985',
                'title'           => 'Post-Call Thank You',
                'content'         => "Hi {#alp#}, thank you for your time today. This is Erixon Network. Call us on {#cbn#} anytime you need assistance. Have a great day.",
            ],
            [
                'template_name'   => 'Erixoncrm9',
                'dlt_template_id' => '1477179143888513483',
                'title'           => 'Referral Request',
                'content'         => "Hi {#alp#}, glad Erixon Network could help. If you know anyone who could benefit from {#cbn#}, we'd appreciate a referral.",
            ],
            [
                'template_name'   => 'Erixoncrm10',
                'dlt_template_id' => '1477179143924773217',
                'title'           => 'Demo Scheduled',
                'content'         => "Hi {#alp#}, your demo with Erixon Network is scheduled for {#alp#} at {#alp#}. To reschedule, please call {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm11',
                'dlt_template_id' => '1477179145927045394',
                'title'           => 'Meeting Reminder',
                'content'         => "Hi {#alp#} , a quick reminder from Erixon Network about our meeting today at {#alp#}. Looking forward to meeting you!",
            ],
            [
                'template_name'   => 'Erixoncrm12',
                'dlt_template_id' => '1477179145935424886',
                'title'           => 'Callback Confirmation',
                'content'         => "Hi {#alp#}, thanks for your request. Erixon Network will call you back at {#alp#}.",
            ],
            [
                'template_name'   => 'Erixoncrm13',
                'dlt_template_id' => '1477179145947847923',
                'title'           => 'Details Shared',
                'content'         => "Hi {#alp#}, Erixon Network has shared the details of {#alp#} with you. Please go through them. For any clarification, call us on {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm14',
                'dlt_template_id' => '1477179145956091737',
                'title'           => 'Quotation Follow-Up',
                'content'         => "Hi {#alp#}, this is Erixon Network following up on the quotation we sent. We will call you shortly to answer any questions.",
            ],
            [
                'template_name'   => 'Erixoncrm15',
                'dlt_template_id' => '1477179145966584025',
                'title'           => 'Special Offer',
                'content'         => "Hi {#alp#}, Erixon Network has a special offer on {#alp#} for you, valid till {#alp#}. Call us on {#cbn#} to know more.",
            ],
            [
                'template_name'   => 'Erixoncrm16',
                'dlt_template_id' => '1477179145978848797',
                'title'           => 'Payment Reminder',
                'content'         => "Hi {#alp#}, this is a gentle reminder from Erixon Network that your payment of {#alp#} is pending. For any help, call us on {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm17',
                'dlt_template_id' => '1477179145986624873',
                'title'           => 'Payment Received',
                'content'         => "Hi {#alp#}, we've received your payment of {#alp#}. Thank you for choosing Erixon Network!",
            ],
            [
                'template_name'   => 'Erixoncrm18',
                'dlt_template_id' => '1477179145999946042',
                'title'           => 'Status Update (Order/Service Ready)',
                'content'         => "Hi {#alp#}, great news! Your {#alp#} from Erixon Network is now{#alp#}. For any help, call us on {#cbn#}.",
            ],
            [
                'template_name'   => 'Erixoncrm19',
                'dlt_template_id' => '1477179146005288215',
                'title'           => 'Feedback Request',
                'content'         => "Hi {#alp#}, thank you for choosing Erixon Network. We'd love your feedback on your experience. Our team will call you shortly to hear your thoughts.",
            ],
            [
                'template_name'   => 'Erixoncrm20',
                'dlt_template_id' => '1477179146012668777',
                'title'           => 'Complaint / Issue Acknowledgement',
                'content'         => "Hi {#alp#}, we've noted your concern at Erixon Network. Our team is working on it and will update you shortly. Thank you for your patience.",
            ],
            [
                'template_name'   => 'Erixoncrm21',
                'dlt_template_id' => '1477179146022687733',
                'title'           => 'Renewal Reminder',
                'content'         => "Hi {#alp#}, your {#alp#} with Erixon Network is due for renewal on {#alp#}. Please call {#cbn#} to renew without any interruption.",
            ],
            [
                'template_name'   => 'Erixoncrm22',
                'dlt_template_id' => '1477179146030403756',
                'title'           => 'Festival / Occasion Greetings',
                'content'         => "Hi {#alp#}, warm wishes from all of us at Erixon Network on {#alp#}. Have a wonderful celebration!",
            ],
            [
                'template_name'   => 'Erixoncrm23',
                'dlt_template_id' => '1477179146039688995',
                'title'           => 'Unable to Reach (Request Call Back)',
                'content'         => "Hi {#alp#}, we've been trying to reach you regarding {#alp#}. Please call us on {#cbn#} at a time convenient for you. Erixon Network.",
            ],
        ];

        foreach ($templates as $row) {
            Template::updateOrCreate(
                ['template_name' => $row['template_name']],
                [
                    'type'            => 'SMS',
                    'dlt_template_id' => $row['dlt_template_id'],
                    'title'           => $row['title'],
                    'content'         => $row['content'],
                    'status'          => 'Active',
                ]
            );
        }
    }
}
