<?php

namespace Tests\Services;

use Tests\TestCase;
use Illuminate\Support\Facades\Notification as SystemNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Carbon\Carbon;

use App\Exceptions\AuthException;
use App\Notifications\GenericNotificationWrapper;
use App\User;
use App\Notification;

class NotificationsServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userNotificationAdmin = $this->createRoleAndUser($this->gas, 'gas.config,movements.admin,notifications.admin');
        $this->userWithNoPerms = User::factory()->create(['gas_id' => $this->gas->id]);

        $this->notification = Notification::factory()->create([
            'creator_id' => $this->userNotificationAdmin->id,
        ]);
    }

    /*
        Salvataggio Notifica con permessi sbagliati
    */
    public function test_fails_to_store()
    {
        $this->expectException(AuthException::class);
        $this->actingAs($this->userWithNoPerms);
        app()->make('NotificationsService')->store([]);
    }

    private function referenceDates()
    {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+20 days'));
        return [$start, $end];
    }

    /*
        Salvataggio Notifica con permessi corretti
    */
    public function test_store()
    {
        $this->actingAs($this->userNotificationAdmin);

        $count_users = User::topLevel()->fullEnabled()->count();
        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->store([
            'type' => 'notification',
            'content' => 'Test',
            'start_date' => printableDate($start),
            'end_date' => printableDate($end),
        ]);

        $this->assertEquals('Test', $notification->content);
        $this->assertEquals($this->userNotificationAdmin->id, $notification->creator->id);
        $this->assertEquals($start, $notification->start_date);
        $this->assertEquals($end, $notification->end_date);
        $this->assertEquals($notification->users()->count(), $count_users);
    }

    /*
        Salvataggio Notifica saltando utenti sospesi
    */
    public function test_store_with_suspended()
    {
        $this->actingAs($this->userNotificationAdmin);

        $initial_count_users = User::topLevel()->fullEnabled()->count();
        $this->userWithNoPerms->suspended_at = Carbon::now();
        $this->userWithNoPerms->save();
        $count_users = User::topLevel()->fullEnabled()->count();
        $this->assertEquals($initial_count_users - 1, $count_users);

        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->store([
            'type' => 'notification',
            'content' => 'Test',
            'start_date' => printableDate($start),
            'end_date' => printableDate($end),
        ]);

        $this->assertEquals('Test', $notification->content);
        $this->assertEquals($this->userNotificationAdmin->id, $notification->creator->id);
        $this->assertEquals($start, $notification->start_date);
        $this->assertEquals($end, $notification->end_date);
        $this->assertEquals($notification->users()->count(), $count_users);
    }

    /*
        Modifica Notifica
    */
    public function test_update()
    {
        $this->actingAs($this->userNotificationAdmin);

        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->update($this->notification->id, [
            'content' => 'Test Modifica',
            'end_date' => printableDate($end),
        ]);

        $this->assertEquals('Test Modifica', $notification->content);
        $this->assertEquals($end, $notification->end_date);
    }

    /*
        Lettura Notifica
    */
    public function test_read()
    {
        $this->actingAs($this->userNotificationAdmin);

        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->store([
            'users' => [$this->userWithNoPerms->id],
            'type' => 'notification',
            'content' => 'Altro Test',
            'start_date' => printableDate($start),
            'end_date' => printableDate($end),
        ]);

        $initial_count = $this->userWithNoPerms->notifications()->count();
        $this->assertTrue($initial_count > 0);
        $this->assertTrue($notification->hasUser($this->userWithNoPerms));
        $this->assertFalse($notification->hasUser($this->userNotificationAdmin));
        $this->assertEquals($this->userWithNoPerms->printableName(), $notification->printableName());

        $this->actingAs($this->userWithNoPerms);
        app()->make('NotificationsService')->markread($notification->id);

        $this->nextRound();

        $next_count = $this->userWithNoPerms->notifications()->count();
        $this->assertTrue($initial_count > $next_count);
    }

    /*
        Invio mail
    */
    public function test_mail()
    {
        SystemNotification::fake();

        $this->actingAs($this->userNotificationAdmin);

        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->store([
            'users' => [$this->userWithNoPerms->id, $this->userNotificationAdmin->id],
            'type' => 'notification',
            'mailed' => true,
            'content' => 'Altro Test',
            'start_date' => printableDate($start),
            'end_date' => printableDate($end),
        ]);

        SystemNotification::assertSentTo([$this->userWithNoPerms, $this->userNotificationAdmin], GenericNotificationWrapper::class);
        SystemNotification::assertCount(2);

        $this->assertEquals('2 utenti', $notification->printableName());
    }

    /*
        Invio mail con allegato
    */
    public function test_mail_attachment()
    {
        SystemNotification::fake();

        $disk_name = config('gasdotto.storage.disk', 'local');
        Storage::fake($disk_name);

        $this->actingAs($this->userNotificationAdmin);

        list($start, $end) = $this->referenceDates();

        $notification = app()->make('NotificationsService')->store([
            'users' => [$this->userWithNoPerms->id, $this->userNotificationAdmin->id],
            'type' => 'notification',
            'mailed' => true,
            'content' => 'Altro Test',
            'start_date' => printableDate($start),
            'end_date' => printableDate($end),
            'file' => UploadedFile::fake()->createWithContent('allegato.txt', 'contenuto di test'),
        ]);

        $attachments = $notification->attachments()->get();
        $this->assertEquals(1, $attachments->count());
        $attachment = $attachments->first();
        $this->assertEquals('allegato.txt', $attachment->filename);
        Storage::disk($disk_name)->assertExists($attachment->path);

        SystemNotification::assertSentTo($this->userWithNoPerms, GenericNotificationWrapper::class, function ($sent) use ($attachment) {
            $mail = $sent->toMail($this->userWithNoPerms);
            $this->assertCount(1, $mail->rawAttachments);
            $this->assertEquals($attachment->name, $mail->rawAttachments[0]['name']);
            $this->assertEquals('contenuto di test', $mail->rawAttachments[0]['data']);
            return true;
        });
    }

    /*
        Selezione speciale utenti
    */
    public function test_unroll()
    {
        $this->assertTrue(!$this->userNotificationAdmin->roles->isEmpty());

        foreach ($this->userNotificationAdmin->roles as $role) {
            $selected = unrollSpecialSelectors(['special::role::' . $role->id]);
            $this->assertEquals(count($selected), $role->users()->count());
            $this->assertTrue(in_array($this->userNotificationAdmin->id, $selected));
        }

        $this->assertTrue(!$this->userAdmin->roles->isEmpty());

        foreach ($this->userAdmin->roles as $role) {
            $selected = unrollSpecialSelectors(['special::role::' . $role->id]);
            $this->assertEquals(count($selected), $role->users()->count());
            $this->assertTrue(in_array($this->userAdmin->id, $selected));
        }
    }

    /*
        Cancellazione Fornitore
    */
    public function test_destroy()
    {
        $this->actingAs($this->userNotificationAdmin);

        $list = app()->make('NotificationsService')->list(null, null);
        app()->make('NotificationsService')->destroy($this->notification->id);

        $this->nextRound();

        $list_next = app()->make('NotificationsService')->list(null, null);
        $this->assertEquals($list_next->count(), $list->count() - 1);
    }
}
