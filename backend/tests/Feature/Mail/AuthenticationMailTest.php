<?php

namespace Tests\Feature\Mail;

use App\Mail\EmailConfirmedMail;
use App\Mail\EmailVerificationOtpMail;
use App\Mail\PasswordResetOtpMail;
use Tests\TestCase;

class AuthenticationMailTest extends TestCase
{
    public function test_verification_email_renders_secure_html_and_text_variants(): void
    {
        $mail = new EmailVerificationOtpMail('123456<script>alert(1)</script>');

        $this->assertSame('Verify your Budget Planner email', $mail->envelope()->subject);
        $this->assertSame('mail.email-verification-otp-html', $mail->content()->view);
        $this->assertStringNotContainsString('123456', $mail->envelope()->subject);
        $mail->assertSeeInHtml('123456&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $mail->assertDontSeeInHtml('<script', false);
        $mail->assertSeeInHtml('expires in 10 minutes');
        $mail->assertSeeInText('expires in 10 minutes');
        $this->assertNoRemoteContent($mail->render());
    }

    public function test_password_reset_email_renders_secure_html_and_text_variants(): void
    {
        $mail = new PasswordResetOtpMail('654321');

        $this->assertSame('Reset your Budget Planner password', $mail->envelope()->subject);
        $this->assertSame('mail.password-reset-otp-html', $mail->content()->view);
        $this->assertStringNotContainsString('654321', $mail->envelope()->subject);
        $mail->assertSeeInHtml('654321');
        $mail->assertSeeInHtml('expires in 10 minutes');
        $mail->assertSeeInHtml('did not request');
        $mail->assertSeeInText('expires in 10 minutes');
        $this->assertNoRemoteContent($mail->render());
    }

    public function test_confirmation_email_contains_no_otp_or_sensitive_account_data(): void
    {
        $mail = new EmailConfirmedMail;
        $html = $mail->render();

        $this->assertSame('Your Budget Planner email is confirmed', $mail->envelope()->subject);
        $mail->assertSeeInHtml('successfully confirmed');
        $mail->assertSeeInText('successfully confirmed');
        $this->assertStringNotContainsStringIgnoringCase('password', $html);
        $this->assertStringNotContainsStringIgnoringCase('token', $html);
        $this->assertStringNotContainsString('123456', $html);
        $this->assertStringNotContainsString('654321', $html);
        $this->assertNoRemoteContent($html);
    }

    private function assertNoRemoteContent(string $html): void
    {
        $this->assertStringNotContainsStringIgnoringCase('<script', $html);
        $this->assertStringNotContainsStringIgnoringCase('<img', $html);
        $this->assertStringNotContainsStringIgnoringCase('http://', $html);
        $this->assertStringNotContainsStringIgnoringCase('https://', $html);
    }
}
