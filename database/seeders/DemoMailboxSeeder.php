<?php

namespace Database\Seeders;

use App\Enums\AnalysisStatus;
use App\Enums\MailCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample mail for the demo account, so the list, tabs, chips and assistant can be
 * tried without connecting a real Gmail account. Delete and reply need Gmail.
 */
class DemoMailboxSeeder extends Seeder
{
    public function run(User $user): void
    {
        $user->emails()->delete();

        foreach ($this->sampleMails() as $index => $mail) {
            [$hoursAgo, $name, $address, $category, $subject, $body, $summary, $score] = $mail;

            $messageId = 'demo'.str_pad((string) $index, 4, '0', STR_PAD_LEFT);

            $email = $user->emails()->create([
                'gmail_message_id' => $messageId,
                'gmail_thread_id' => $messageId,
                'message_id_header' => "<{$messageId}@demo.mailmind.test>",
                'sender_name' => $name,
                'sender_email' => $address,
                'to_recipients' => $user->email,
                'subject' => $subject,
                'snippet' => Str::limit($body, 140, '...'),
                'category' => $category,
                'label_ids' => ['INBOX'],
                'received_at' => now()->subHours($hoursAgo),
                'summary' => $summary,
                'priority_score' => $score,
                'analysis_status' => $summary ? AnalysisStatus::Analysed : AnalysisStatus::Pending,
                'analysed_at' => $summary ? now() : null,
            ]);

            $email->body()->create([
                'body_text' => $body,
                'body_html' => $category === MailCategory::Promotions
                    ? '<div style="font-family:Arial;padding:16px"><h2 style="color:#c0392b">'.e($subject).'</h2><p>'.e($body).'</p><p><a href="https://example.com">Shop now</a></p></div>'
                    : null,
            ]);
        }
    }

    /**
     * @return array<int, array{0: int, 1: string, 2: string, 3: MailCategory, 4: string, 5: string, 6: ?string, 7: ?int}>
     */
    private function sampleMails(): array
    {
        $primary = MailCategory::Primary;
        $promotions = MailCategory::Promotions;
        $social = MailCategory::Social;
        $updates = MailCategory::Updates;
        $forums = MailCategory::Forums;
        $spam = MailCategory::Spam;

        return [
            [2, 'Rahul Mehta', 'rahul.mehta@example.com', $primary, 'Q4 budget draft needs your sign off', "Hi,\n\nI have attached the Q4 budget draft. Finance needs your sign off by Friday 5pm so they can close the month.\n\nThanks,\nRahul", 'Rahul needs your sign off on the Q4 budget draft by Friday 5pm.', 88],
            [5, 'Acme Hosting', 'billing@acmehosting.example', $updates, 'Invoice INV-20431 is due in 3 days', 'Your invoice INV-20431 for 4,800 INR is due on 30 November. Pay from the billing page to avoid service interruption.', 'Hosting invoice INV-20431 for 4,800 INR is due on 30 November.', 76],
            [9, 'Priya Nair', 'priya.nair@example.com', $primary, 'Lunch on Thursday?', 'Hey! Are you free for lunch on Thursday around 1? There is a new place near the office.', 'Priya asks if you are free for lunch on Thursday at 1pm.', 55],
            [20, 'Google', 'no-reply@accounts.google.example', $updates, 'Security alert: new sign in on Windows', 'We noticed a new sign in to your account from a Windows device in Pune. If this was you, you can ignore this mail.', 'New sign in to your Google account from Windows in Pune, check it was you.', 72],
            [26, 'Rahul Mehta', 'rahul.mehta@example.com', $primary, 'Notes from the client call', 'Quick notes from today: client wants the beta by mid December, and they asked for SSO in phase two.', 'Client wants the beta by mid December and SSO in phase two.', 61],
            [30, 'Myntra', 'offers@myntra.example', $promotions, 'Flat 60% off this weekend only', 'Our biggest sale of the season is here. Flat 60% off on top brands, this weekend only.', 'Weekend sale with 60% off on fashion brands.', 12],
            [33, 'LinkedIn', 'notifications@linkedin.example', $social, 'You appeared in 14 searches this week', 'You appeared in 14 searches this week. See who is looking at your profile.', 'LinkedIn says you appeared in 14 searches this week.', 18],
            [40, 'HDFC Bank', 'alerts@hdfcbank.example', $updates, 'Credit card statement for November', 'Your credit card statement for November is ready. Total due 23,410 INR, minimum due 1,170 INR, payment due date 12 December.', 'November card statement: 23,410 INR due by 12 December.', 70],
            [46, 'Laravel News', 'newsletter@laravel-news.example', $promotions, 'Laravel 13.4 is out', 'This week: Laravel 13.4 ships with new queue helpers, plus tips on testing HTTP clients.', 'Weekly Laravel newsletter about the 13.4 release.', 20],
            [52, 'Ankit Shah', 'ankit@example.com', $primary, 'Can you review my pull request?', "Hi, I opened PR #212 for the export feature. Could you review it before tomorrow's standup?", 'Ankit asks you to review PR #212 before tomorrow\'s standup.', 74],
            [60, 'Swiggy', 'noreply@swiggy.example', $updates, 'Your order receipt', 'Thanks for ordering. Your receipt for order #88213 totalling 642 INR is attached.', 'Receipt for food order #88213, 642 INR.', 30],
            [70, 'Stack Overflow', 'do-not-reply@stackoverflow.example', $forums, 'New answer to your question about MySQL fulltext', "Someone posted a new answer to your question 'Why does MySQL fulltext ignore short words?'.", 'New answer on your MySQL fulltext question.', 35],
            [80, 'Instagram', 'no-reply@instagram.example', $social, 'meera.k and 3 others liked your photo', 'meera.k and 3 others liked your photo.', 'Instagram likes on your photo.', 8],
            [96, 'Rahul Mehta', 'rahul.mehta@example.com', $primary, 'Offsite venue options', 'Shortlisted three venues for the offsite. Can you pick one by Monday?', 'Rahul wants you to pick one of three offsite venues by Monday.', 64],
            [110, 'Amazon', 'shipment-tracking@amazon.example', $updates, 'Your package has been delivered', 'Your package with the USB-C hub was delivered today.', 'Your USB-C hub was delivered.', 25],
            [130, 'Lottery Board', 'winner@claim-prize.example', $spam, 'You have won 50,00,000 INR', 'Congratulations! Reply with your bank details to claim your prize.', 'Prize scam asking for bank details.', 2],
            [150, 'Sneha Iyer', 'sneha.iyer@example.com', $primary, 'Re: Contract renewal', 'We are fine with the renewal terms. Please send the final contract for signature.', 'Sneha accepts the renewal terms and wants the final contract.', 80],
            [170, 'Coursera', 'no-reply@coursera.example', $promotions, 'Courses picked for you', 'Based on your interests, here are some courses on machine learning and system design.', null, null],
            [200, 'GitHub', 'noreply@github.example', $updates, '[mailmind] CI failed on main', "The workflow 'tests' failed on main for commit 541e889.", 'CI tests failed on the main branch.', 66],
            [260, 'Zomato', 'promotions@zomato.example', $promotions, 'Free delivery on your next 3 orders', 'Use code FREE3 to get free delivery on your next three orders.', 'Free delivery code for the next three orders.', 10],
            [320, 'Electricity Board', 'billing@mseb.example', $updates, 'Electricity bill for November', 'Your electricity bill for November is 2,140 INR. Due date 5 December.', 'Electricity bill of 2,140 INR due 5 December.', 68],
            [400, 'Dev Community', 'digest@forum.example', $forums, 'Weekly digest: 12 new threads', "12 new threads this week, including 'How do you structure Laravel services?'.", 'Weekly forum digest with 12 new threads.', 22],
        ];
    }
}
