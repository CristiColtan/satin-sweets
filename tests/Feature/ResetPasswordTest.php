<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    // migrările folosesc SQL specific PostgreSQL, iar RefreshDatabase golește baza
    protected function beforeRefreshingDatabase()
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql' || !str_contains($connection->getDatabaseName(), 'test')) {
            $this->markTestSkipped('Necesită o bază PostgreSQL separată, cu „test” în nume.');
        }
    }

    private function messages()
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }

    public function test_link_from_email_resets_password_once(): void
    {
        $user = User::create(['first_name' => 'Ana', 'last_name' => 'Test', 'email' => 'ana+1@example.com', 'password' => 'parola-veche']);

        $known = $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();
        $message = $this->messages()->sole()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertSame('Resetează-ți parola', $message->getSubject());
        $this->assertStringContainsString('Bună, Ana!', $message->getHtmlBody());

        preg_match('~\S+/reset-password\?(\S+)~', $message->getTextBody(), $link);
        $this->assertStringContainsString(e($link[0]), $message->getHtmlBody());
        parse_str($link[1], $query);
        $this->assertSame($user->email, $query['email']);
        $data = [...$query, 'password' => 'parola-noua', 'password_confirmation' => 'parola-noua'];

        $this->postJson('/api/reset-password', $data)->assertOk();
        $this->assertTrue(Hash::check('parola-noua', $user->fresh()->password));

        $this->postJson('/api/reset-password', $data)->assertStatus(422)
            ->assertJsonPath('message', 'Linkul de resetare nu mai este valabil. Cere unul nou din „Recuperează parola”.');

        // răspunsul nu arată dacă există contul
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nimeni@example.com'])->assertOk();
        $this->assertSame($known->json(), $unknown->json());
        $this->assertCount(1, $this->messages());
    }
}
