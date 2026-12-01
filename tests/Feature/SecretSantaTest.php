<?php

namespace Tests\Feature;

use App\Models\GiftList;
use App\Models\Idea;
use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Models\User;
use App\Services\SecretSantaDrawer;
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
    private function createSecretSanta(int $acceptedCount = 3): array
    {
        $organizer = User::factory()->create();
        $secretSanta = SecretSanta::create(['organizer_id' => $organizer->id, 'name' => 'Noël']);

        $participants = [$secretSanta->participants()->create([
            'user_id' => $organizer->id,
            'status' => SecretSantaParticipant::STATUS_ACCEPTED,
        ])];
        for ($i = 1; $i < $acceptedCount; $i++) {
            $participants[] = $secretSanta->participants()->create([
                'user_id' => User::factory()->create()->id,
                'status' => SecretSantaParticipant::STATUS_ACCEPTED,
            ]);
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

    public function test_only_accepted_participants_are_drawn(): void
    {
        [$secretSanta, $participants] = $this->createSecretSanta(3);
        $pending = $secretSanta->participants()->create([
            'user_id' => User::factory()->create()->id,
            'status' => SecretSantaParticipant::STATUS_INVITED,
        ]);

        (new SecretSantaDrawer)->draw($secretSanta);

        $this->assertNotNull($secretSanta->fresh()->drawn_at);
        $this->assertNull($pending->fresh()->receiver_id);
        foreach ($participants as $participant) {
            $this->assertNotNull($participant->fresh()->receiver_id);
        }
        $this->assertSame(0, SecretSantaParticipant::where('receiver_id', $pending->id)->count());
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
        } catch (DomainException) {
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
}
