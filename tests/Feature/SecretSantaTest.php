<?php

namespace Tests\Feature;

use App\Models\GiftList;
use App\Models\Idea;
use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Models\User;
use App\Notifications\NotifySecretSantaDrawn;
use App\Notifications\NotifySecretSantaInvitation;
use App\Services\SecretSantaDrawer;
use App\Support\SecretMateIcons;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SecretSantaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: SecretSanta, 1: SecretSantaParticipant[]}
     */
    private function createSecretSanta(int $participantCount = 3): array
    {
        $organizer = User::factory()->create();
        $secretSanta = SecretSanta::create(['organizer_id' => $organizer->id, 'name' => 'Noël']);

        $participants = [$secretSanta->participants()->create(['user_id' => $organizer->id])];
        for ($i = 1; $i < $participantCount; $i++) {
            $participants[] = $secretSanta->participants()->create(['user_id' => User::factory()->create()->id]);
        }

        return [$secretSanta, $participants];
    }

    /**
     * Draw, then return the participant who drew $receiver.
     */
    private function drawAndFindGiverOf(SecretSanta $secretSanta, SecretSantaParticipant $receiver): SecretSantaParticipant
    {
        (new SecretSantaDrawer)->draw($secretSanta);

        return SecretSantaParticipant::where('receiver_id', $receiver->id)->firstOrFail();
    }

    private function shareList(SecretSantaParticipant $participant, array $listOverrides = []): GiftList
    {
        $list = GiftList::factory()->create(array_merge([
            'user_id' => $participant->user_id,
            'user_name' => $participant->user->name,
        ], $listOverrides));
        $participant->lists()->attach($list);

        return $list;
    }

    public function test_every_participant_gets_someone(): void
    {
        [$secretSanta, $participants] = $this->createSecretSanta(3);

        (new SecretSantaDrawer)->draw($secretSanta);

        $this->assertNotNull($secretSanta->fresh()->drawn_at);
        foreach ($participants as $participant) {
            $this->assertNotNull($participant->fresh()->receiver_id);
        }
    }

    public function test_a_draw_cannot_happen_twice(): void
    {
        [$secretSanta] = $this->createSecretSanta(3);
        (new SecretSantaDrawer)->draw($secretSanta);

        $this->expectExceptionObject(new DomainException('already_drawn'));
        (new SecretSantaDrawer)->draw($secretSanta);
    }

    public function test_a_draw_needs_at_least_three_participants(): void
    {
        [$secretSanta] = $this->createSecretSanta(2);

        $this->expectExceptionObject(new DomainException('participant_count'));
        (new SecretSantaDrawer)->draw($secretSanta);
    }

    public function test_an_impossible_draw_leaves_nothing_assigned(): void
    {
        [$secretSanta, [$a, $b, $c]] = $this->createSecretSanta(3);
        foreach ([$a, $b] as $giver) {
            $secretSanta->exclusions()->create(['giver_id' => $giver->id, 'receiver_id' => $c->id]);
        }

        try {
            (new SecretSantaDrawer)->draw($secretSanta);
            $this->fail('The draw should be impossible.');
        } catch (DomainException $exception) {
            $this->assertSame('impossible', $exception->getMessage());
        }

        $this->assertNull($secretSanta->fresh()->drawn_at);
        $this->assertSame(0, SecretSantaParticipant::whereNotNull('receiver_id')->count());
    }

    public function test_the_secret_santa_can_see_and_reserve_on_the_shared_list(): void
    {
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $list = $this->shareList($receiver);
        $idea = Idea::factory()->create([
            'list_id' => $list->id,
            'user_id' => $receiver->user_id,
            'user_name' => $receiver->user->name,
            'status' => 'available',
            'status_user' => '',
            'status_user_id' => null,
        ]);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);

        $this->actingAs($giver->user)
            ->get("/lists/{$list->id}")
            ->assertInertia(fn (Assert $page) => $page->has('ideas_available', 1));

        $this->actingAs($giver->user)
            ->patch("/ideas/{$idea->id}/reserve", ['userName' => $giver->user->name])
            ->assertRedirect();
        $this->assertSame('reserved', $idea->fresh()->status);
    }

    public function test_the_owner_is_not_told_who_drew_them(): void
    {
        Notification::fake();
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $list = $this->shareList($receiver);
        $this->drawAndFindGiverOf($secretSanta, $receiver);

        Notification::assertNothingSentTo($receiver->user);
        $this->assertSame(0, $list->followers()->count());
        $this->actingAs($receiver->user)
            ->get("/lists/{$list->id}")
            ->assertInertia(fn (Assert $page) => $page->has('followers', 0));
    }

    public function test_other_participants_and_unshared_lists_stay_closed(): void
    {
        [$secretSanta, $participants] = $this->createSecretSanta(3);
        $receiver = $participants[2];
        $sharedList = $this->shareList($receiver);
        $unsharedList = GiftList::factory()->create(['user_id' => $receiver->user_id, 'user_name' => $receiver->user->name]);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);
        $other = collect($participants)->first(fn ($p) => $p->isNot($giver) && $p->isNot($receiver));

        $this->actingAs($other->user)
            ->get("/lists/{$sharedList->id}")
            ->assertInertia(fn (Assert $page) => $page->has('ideas_available', 0)->missing('list.user_lastname'));

        $this->actingAs($giver->user)
            ->get("/lists/{$unsharedList->id}")
            ->assertInertia(fn (Assert $page) => $page->missing('list.user_lastname'));
    }

    public function test_a_list_shared_after_the_draw_is_accessible(): void
    {
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);
        $list = $this->shareList($receiver);

        $this->assertTrue(\App\Support\ListAccess::isSecretSantaOf($giver->user_id, $list));
    }

    public function test_the_giver_sees_the_receivers_followed_lists_too(): void
    {
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);
        $followedList = GiftList::factory()->create(['user_id' => $receiver->user_id, 'user_name' => $receiver->user->name]);
        $giver->user->followedLists()->attach($followedList, ['private_code' => '1234']);

        $this->actingAs($giver->user)
            ->get("/secret-mate/{$secretSanta->id}")
            ->assertInertia(fn (Assert $page) => $page->where('receiver.lists.0.id', $followedList->id));

        $this->actingAs($giver->user)
            ->get("/lists/{$followedList->id}")
            ->assertInertia(fn (Assert $page) => $page->where('isSecretSanta', true));
    }

    public function test_the_drawn_person_is_revealed_once(): void
    {
        [$secretSanta, [$participant]] = $this->createSecretSanta(3);

        $this->actingAs($participant->user)->post("/secret-mate/{$secretSanta->id}/reveal")->assertForbidden();
        $this->actingAs($participant->user)
            ->get("/secret-mate/{$secretSanta->id}")
            ->assertInertia(fn (Assert $page) => $page->where('participants.0.revealed', null));

        (new SecretSantaDrawer)->draw($secretSanta);
        $this->actingAs($participant->user)
            ->get("/secret-mate/{$secretSanta->id}")
            ->assertInertia(fn (Assert $page) => $page->where('receiver.revealed', false));

        $this->actingAs($participant->user)->post("/secret-mate/{$secretSanta->id}/reveal")->assertRedirect();
        $this->actingAs($participant->user)
            ->get("/secret-mate/{$secretSanta->id}")
            ->assertInertia(fn (Assert $page) => $page->where(
                'participants',
                fn ($participants) => collect($participants)->where('isMe', true)->sole()['revealed'] === true,
            ));
        $revealedAt = $participant->fresh()->revealed_at;
        $this->assertNotNull($revealedAt);

        $this->travel(1)->hours();
        $this->actingAs($participant->user)->post("/secret-mate/{$secretSanta->id}/reveal");
        $this->assertEquals($revealedAt, $participant->fresh()->revealed_at);
    }

    public function test_a_private_list_stays_closed_even_when_shared(): void
    {
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $list = $this->shareList($receiver, ['isPrivate' => true]);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);

        $this->actingAs($giver->user)->get("/lists/{$list->id}")->assertNotFound();
    }

    public function test_assignments_are_hidden_from_serialization(): void
    {
        [$secretSanta, [$participant]] = $this->createSecretSanta(3);
        (new SecretSantaDrawer)->draw($secretSanta);

        $this->assertArrayNotHasKey('receiver_id', $participant->fresh()->toArray());
        $this->assertArrayNotHasKey('invite_code', $secretSanta->fresh()->toArray());
    }

    public function test_the_organizer_creates_a_draw_and_takes_part(): void
    {
        $organizer = User::factory()->create();

        $this->actingAs($organizer)
            ->post('/secret-mate', ['name' => 'Noël', 'budget' => '30,50', 'exchange_date' => now()->addWeek()->toDateString()])
            ->assertRedirect();

        $secretSanta = SecretSanta::firstOrFail();
        $this->assertSame('30.50', $secretSanta->budget);
        $this->assertSame($organizer->id, $secretSanta->participants()->sole()->user_id);
    }

    public function test_the_organizer_can_only_add_owners_of_lists_they_follow(): void
    {
        Notification::fake();
        [$secretSanta, [$organizer]] = $this->createSecretSanta(1);
        [$friend, $friendList] = $this->createGiftListWithOwner();
        $organizer->user->followedLists()->attach($friendList, ['private_code' => '1234']);
        $stranger = User::factory()->create();

        $this->actingAs($organizer->user)
            ->post("/secret-mate/{$secretSanta->id}/participants", ['user_ids' => [$stranger->id]])
            ->assertSessionHasErrors('user_ids.0');

        $this->actingAs($organizer->user)
            ->post("/secret-mate/{$secretSanta->id}/participants", ['user_ids' => [$friend->id]])
            ->assertSessionHasNoErrors();

        // Added straight away, sharing nothing until they pick their lists.
        $added = $secretSanta->participants()->where('user_id', $friend->id)->sole();
        $this->assertSame(0, $added->lists()->count());
        Notification::assertNothingSent();
    }

    public function test_a_participant_shares_their_own_shared_lists_only(): void
    {
        [$secretSanta, [, $participant]] = $this->createSecretSanta(2);
        $ownList = GiftList::factory()->create(['user_id' => $participant->user_id, 'user_name' => 'x']);
        $privateList = GiftList::factory()->create(['user_id' => $participant->user_id, 'user_name' => 'x', 'isPrivate' => true]);
        [, $otherList] = $this->createGiftListWithOwner();

        foreach ([$privateList, $otherList] as $forbiddenList) {
            $this->actingAs($participant->user)
                ->put("/secret-mate/{$secretSanta->id}/lists", ['list_ids' => [$forbiddenList->id]])
                ->assertSessionHasErrors('list_ids.0');
        }

        $this->actingAs($participant->user)
            ->put("/secret-mate/{$secretSanta->id}/lists", ['list_ids' => [$ownList->id]])
            ->assertRedirect();

        $this->assertSame([$ownList->id], $participant->lists()->pluck('gift_lists.id')->all());
    }

    public function test_strangers_cannot_see_a_draw(): void
    {
        [$secretSanta] = $this->createSecretSanta(3);

        $this->actingAs(User::factory()->create())->get("/secret-mate/{$secretSanta->id}")->assertForbidden();
    }

    public function test_only_the_organizer_draws_and_everyone_is_notified(): void
    {
        Notification::fake();
        [$secretSanta, $participants] = $this->createSecretSanta(3);

        $this->actingAs($participants[1]->user)->post("/secret-mate/{$secretSanta->id}/draw")->assertForbidden();

        $this->actingAs($participants[0]->user)->post("/secret-mate/{$secretSanta->id}/draw")->assertSessionHasNoErrors();

        $this->assertTrue($secretSanta->fresh()->isDrawn());
        Notification::assertSentTo(
            collect($participants)->pluck('user'),
            NotifySecretSantaDrawn::class,
            fn ($notification, array $channels) => in_array('mail', $channels),
        );
    }

    public function test_the_drawn_e_mail_does_not_reveal_who_was_drawn(): void
    {
        [$secretSanta, $participants] = $this->createSecretSanta(3);
        (new SecretSantaDrawer)->draw($secretSanta);

        foreach ($participants as $participant) {
            $mail = (new NotifySecretSantaDrawn($secretSanta))->toMail($participant->user)->render();
            $drawn = $participant->fresh()->receiver->user;

            $this->assertStringNotContainsString($drawn->name, (string) $mail);
        }
    }

    public function test_each_participant_gets_a_different_icon(): void
    {
        [, $participants] = $this->createSecretSanta(5);

        $icons = collect($participants)->map(fn ($participant) => $participant->fresh()->icon);

        $this->assertCount(5, $icons->unique());
        $this->assertEmpty($icons->diff(SecretMateIcons::all()));
        foreach ($icons as $icon) {
            $this->assertFileExists(public_path("images/secret-mate/{$icon}.svg"));
        }
    }

    public function test_the_organizer_only_learns_who_they_drew(): void
    {
        [$secretSanta, $participants] = $this->createSecretSanta(4);
        $organizer = $participants[0];
        (new SecretSantaDrawer)->draw($secretSanta);
        $drawn = $organizer->fresh()->receiver;

        $response = $this->actingAs($organizer->user)->get("/secret-mate/{$secretSanta->id}");

        $response->assertInertia(fn (Assert $page) => $page
            ->where('receiver.name', $drawn->user->name)
            ->where('secretSanta.canManage', false)
            ->has('exclusions', 0)
            ->missing('participants.0.receiver_id')
        );
        $this->assertStringNotContainsString('receiver_id', $response->getContent());
    }

    public function test_an_impossible_draw_is_reported_to_the_organizer(): void
    {
        [$secretSanta, [$a, $b, $c]] = $this->createSecretSanta(3);
        foreach ([$a, $b] as $giver) {
            $secretSanta->exclusions()->create(['giver_id' => $giver->id, 'receiver_id' => $c->id]);
        }

        $this->actingAs($a->user)
            ->post("/secret-mate/{$secretSanta->id}/draw")
            ->assertSessionHasErrors('draw');
    }

    public function test_exclusions_only_link_participants_of_the_same_draw(): void
    {
        [$secretSanta, [$organizer, $other]] = $this->createSecretSanta(2);
        [, [$outsider]] = $this->createSecretSanta(1);

        $this->actingAs($organizer->user)
            ->post("/secret-mate/{$secretSanta->id}/exclusions", ['giver_id' => $organizer->id, 'receiver_id' => $outsider->id])
            ->assertSessionHasErrors('receiver_id');

        $this->actingAs($organizer->user)
            ->post("/secret-mate/{$secretSanta->id}/exclusions", ['giver_id' => $organizer->id, 'receiver_id' => $other->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $secretSanta->exclusions()->count());
    }

    public function test_a_two_way_exclusion_is_added_and_removed_as_a_pair(): void
    {
        [$secretSanta, [$organizer, $other]] = $this->createSecretSanta(2);
        $url = "/secret-mate/{$secretSanta->id}/exclusions";

        $this->actingAs($organizer->user)
            ->post($url, ['giver_id' => $organizer->id, 'receiver_id' => $other->id, 'both_ways' => true]);
        $this->assertTrue($secretSanta->exclusions()->where(['giver_id' => $other->id, 'receiver_id' => $organizer->id])->exists());

        $exclusion = $secretSanta->exclusions()->where('giver_id', $organizer->id)->sole();
        $this->actingAs($organizer->user)->delete("{$url}/{$exclusion->id}", ['both_ways' => true]);
        $this->assertSame(0, $secretSanta->exclusions()->count());
    }

    public function test_the_organizer_invites_someone_by_email(): void
    {
        Notification::fake();
        [$secretSanta, [$organizer, $other]] = $this->createSecretSanta(2);
        $url = "/secret-mate/{$secretSanta->id}/invitations";

        $this->actingAs($other->user)->post($url, ['name' => 'Léa', 'email' => 'lea@example.com'])->assertForbidden();
        $this->actingAs($organizer->user)->post($url, ['name' => 'Léa', 'email' => 'lea@example.com'])->assertSessionHasNoErrors();
        $this->actingAs($organizer->user)->post($url, ['name' => 'Léa', 'email' => 'lea@example.com'])->assertSessionHasErrors('email');
        $this->actingAs($organizer->user)->post($url, ['name' => 'Moi', 'email' => $other->user->email])->assertSessionHasErrors('email');

        $invitation = $secretSanta->invitations()->sole();
        Notification::assertSentOnDemand(
            NotifySecretSantaInvitation::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'lea@example.com',
        );
        $this->assertStringContainsString(
            $invitation->token,
            (new NotifySecretSantaInvitation($invitation))->toMail(new \stdClass)->actionUrl,
        );
    }

    public function test_an_invitee_without_account_signs_up_then_lands_on_the_join_page(): void
    {
        [$secretSanta] = $this->createSecretSanta(2);
        $invitation = $secretSanta->invitations()->create(['name' => 'Léa', 'email' => 'lea@example.com']);
        $joinUrl = route('secret-santas.join', $secretSanta->invite_code);

        $this->get("/secret-mate/invitations/{$invitation->token}")
            ->assertRedirect(route('register', ['name' => 'Léa', 'email' => 'lea@example.com']));
        $this->assertSame($joinUrl, session('url.intended'));

        $newcomer = User::factory()->create(['email' => 'lea@example.com']);
        $this->actingAs($newcomer)
            ->post($joinUrl)
            ->assertRedirect(route('secret-santas.show', $secretSanta));
        $this->assertSame(0, $secretSanta->invitations()->count());
    }

    public function test_an_invitation_is_no_longer_pending_once_the_person_takes_part(): void
    {
        [$secretSanta] = $this->createSecretSanta(2);
        $friend = User::factory()->create();
        $secretSanta->invitations()->create(['name' => $friend->name, 'email' => $friend->email]);

        $secretSanta->participants()->create(['user_id' => $friend->id]);

        $this->assertSame(0, $secretSanta->invitations()->count());
    }

    public function test_the_organizer_edits_the_draw_even_after_it_happened(): void
    {
        [$secretSanta, [$organizer, $other]] = $this->createSecretSanta(3);
        $secretSanta->update(['exchange_date' => now()->subDay()]);
        (new SecretSantaDrawer)->draw($secretSanta);
        $url = "/secret-mate/{$secretSanta->id}";

        $this->actingAs($other->user)->put($url, ['name' => 'Piraté'])->assertForbidden();

        // A past date may stay as it is, but not be newly chosen.
        $this->actingAs($organizer->user)
            ->put($url, ['name' => 'Noël 2026', 'budget' => '20', 'exchange_date' => $secretSanta->exchange_date->toDateString()])
            ->assertSessionHasNoErrors();
        $this->actingAs($organizer->user)
            ->put($url, ['name' => 'Noël 2026', 'exchange_date' => now()->subWeek()->toDateString()])
            ->assertSessionHasErrors('exchange_date');

        $this->assertSame('Noël 2026', $secretSanta->fresh()->name);
    }

    public function test_the_list_tells_past_and_revealed_draws_apart(): void
    {
        [$secretSanta, [$participant]] = $this->createSecretSanta(3);
        $secretSanta->update(['exchange_date' => now()->subDay()]);
        (new SecretSantaDrawer)->draw($secretSanta);
        $participant->forceFill(['revealed_at' => now()])->save();

        $this->actingAs($participant->user)
            ->get('/secret-mate')
            ->assertInertia(fn (Assert $page) => $page
                ->where('secretSantas.0.isPast', true)
                ->where('secretSantas.0.revealed', true));
    }

    public function test_an_unknown_invitation_token_is_not_found(): void
    {
        $this->get('/secret-mate/invitations/nope')->assertNotFound();
    }

    public function test_anyone_with_the_link_can_join_until_the_draw(): void
    {
        [$secretSanta] = $this->createSecretSanta(3);
        $newcomer = User::factory()->create();
        $link = "/secret-mate/join/{$secretSanta->invite_code}";

        $this->actingAs($newcomer)->get($link)->assertOk();
        $this->actingAs($newcomer)->post($link, ['list_ids' => []])->assertRedirect("/secret-mate/{$secretSanta->id}");
        $this->assertTrue($secretSanta->participants()->where('user_id', $newcomer->id)->exists());

        (new SecretSantaDrawer)->draw($secretSanta);
        $this->actingAs(User::factory()->create())->post($link, ['list_ids' => []])->assertForbidden();
    }

    public function test_the_secret_santa_lands_on_the_list_itself(): void
    {
        [$secretSanta, [, , $receiver]] = $this->createSecretSanta(3);
        $list = $this->shareList($receiver);
        $giver = $this->drawAndFindGiverOf($secretSanta, $receiver);

        $this->actingAs($giver->user)
            ->get("/lists/{$list->id}")
            ->assertInertia(fn (Assert $page) => $page->where('isReader', true));
    }
}
